<?php

namespace App\Services;

use App\Livewire\Auth\ConfirmAction;
use App\Livewire\Profile\UserProfile;
use App\Livewire\Store\CreateStore;
use App\Livewire\SuperAdmin\PlatformComponent;
use App\Models\CashTransaction;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ServiceOrder;
use App\Models\StoreMembership;
use App\Models\SubscriptionPayment;
use App\Models\TechnicianProfile;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleComponents\ComponentContext;

use function Livewire\store;

class DashboardSecurity
{
    private const SENSITIVE = [
        'resetPassword', 'deleteOrder', 'voidPayment', 'confirmRefund', 'confirmCancel',
        'savePlan', 'toggleArchive', 'executeAction', 'confirmStatusChange', 'reviewStatusChange',
        'revokeSessions', 'sendPasswordReset', 'saveSettings', 'restoreDefaults', 'reseedDefaults',
        'createManualInvoice', 'markExpired', 'toggleStatus', 'updateTechnician',
    ];

    private const ONCE = [
        'storeOrder', 'recordPayment', 'voidPayment', 'submitCashIn', 'submitExpense',
        'submitStockAdjustment', 'addItem', 'removeItem', 'generateInvoice', 'confirmRefund',
        'createManualInvoice', 'executeAction', 'payWithMidtrans', 'createStore',
    ];

    public function register(): void
    {
        $this->registerAuditEvents();

        Livewire::listen('dehydrate', function (Component $component, ComponentContext $context): void {
            if ($this->applies($component)) {
                $context->addMemo('dashboardActor', $this->actor($component));
                $context->addMemo('dashboardNonce', Str::random(32));
            }
        });

        Livewire::listen('hydrate', function (Component $component, array $memo): void {
            if (! $this->applies($component)) {
                return;
            }

            abort_unless(auth()->user()?->fresh()?->status === 'active'
                && isset($memo['dashboardNonce']), 403);
            abort_unless(($memo['dashboardActor'] ?? null) === $this->actor($component), 404);

            store($component)->set('dashboardNonce', $memo['dashboardNonce']);
            if (! $this->personal($component) && ! $component instanceof PlatformComponent) {
                $tenant = app(TenantContext::class);
                $membership = $tenant->getMembership()?->fresh(['store']);
                abort_unless($membership && $membership->user_id === auth()->id()
                    && $membership->status === 'active' && $membership->store_id === $tenant->getStoreId()
                    && $membership->role === $tenant->getRole()
                    && in_array($membership->role, ['owner', 'admin', 'technician'], true)
                    && $membership->store?->status === 'active', 403);
                $tenant->setStore($membership->store, $membership);

                foreach (['order', 'customer'] as $field) {
                    if (property_exists($component, $field) && isset($component->{$field})) {
                        abort_unless($component->{$field}->store_id === $tenant->getStoreId(), 403);
                    }
                }

                if ($tenant->isTechnician()) {
                    $this->authorizeTechnician($component);
                }
            }
        });

        Livewire::listen('call', function (Component $component, string $method, array $params, ComponentContext $context, Closure $stop): void {
            if (! $this->applies($component) || str_starts_with($method, '__')) {
                return;
            }
            $this->guardAction($component, $method, $stop);
        });
    }

    private function registerAuditEvents(): void
    {
        foreach ([Payment::class, CashTransaction::class, Product::class, StoreMembership::class,
            SubscriptionPayment::class, ServiceOrder::class, TechnicianProfile::class] as $class) {
            foreach (['created', 'updated', 'deleted'] as $event) {
                $class::$event(static function (Model $model) use ($event): void {
                    $fields = array_flip(['amount', 'status', 'role', 'stock', 'payment_method', 'total_cost',
                        'total_paid', 'payment_status', 'menu_permissions', 'technician_id', 'selling_price']);
                    $values = array_intersect_key($event === 'updated' ? $model->getChanges() : $model->getAttributes(), $fields);
                    if ($event === 'updated' && ! $values) {
                        return;
                    }
                    $audit = [
                        'actor' => auth()->id(), 'store' => $model->getAttribute('store_id'),
                        'model' => class_basename($model), 'id' => $model->getKey(), 'event' => $event,
                        'before' => array_intersect_key($model->getRawOriginal(), $values),
                        'after' => $event === 'deleted' ? [] : $values,
                    ];
                    $model->getConnection()->afterCommit(static fn () => Log::info('Dashboard change committed', $audit));
                });
            }
        }
    }

    private function applies(Component $component): bool
    {
        return str_starts_with($component::class, 'App\\Livewire\\')
            && ! str_starts_with($component::class, 'App\\Livewire\\Auth\\')
            && ! str_starts_with($component::class, 'App\\Livewire\\Tracking\\');
    }

    private function personal(Component $component): bool
    {
        return $component instanceof UserProfile || $component instanceof CreateStore;
    }

    private function actor(Component $component): string
    {
        $storeId = $this->personal($component) || $component instanceof PlatformComponent
            ? null : app(TenantContext::class)->getStoreId();

        return auth()->id().'|'.$storeId.'|'.($storeId ? app(TenantContext::class)->getRole() : '');
    }

    private function authorizeTechnician(Component $component): void
    {
        $menu = match (class_basename($component)) {
            'OrderIndex', 'OrderDetail', 'PrintReceipt' => 'orders',
            'ProductIndex' => 'inventory',
            'ServiceCatalog' => 'services',
            'CustomerIndex', 'CustomerDetail' => 'customers',
            'TechnicianIndex' => 'technicians',
            'FinanceIndex' => 'finances',
            'ReportDashboard' => 'reports',
            'NotificationList' => 'notifications',
            'ActivityLogIndex' => 'activity_logs',
            'StoreSettings' => 'settings',
            'SubscriptionManager' => 'subscriptions',
            'TenantDashboard', 'MobileMenu' => null,
            default => abort(403),
        };

        if ($menu === null) {
            return;
        }

        $profile = TechnicianProfile::where('user_id', auth()->id())->first();
        $permissions = $profile?->getEffectiveMenuPermissions() ?? TechnicianProfile::DEFAULT_MENU_PERMISSIONS;
        abort_unless(in_array($menu, $permissions, true), 403);
        if (isset($component->order)) {
            abort_unless($component->order->technician_id === auth()->id(), 403);
        }
        if (class_basename($component) === 'PrintReceipt') {
            abort_unless(in_array('print_receipt', $permissions, true), 403);
        }
    }

    private function guardAction(Component $component, string $method, Closure $stop): void
    {
        if (method_exists($component, $method)) {
            $method = (new \ReflectionMethod($component, $method))->getName();
        }
        $platform = $component instanceof PlatformComponent;
        $tenant = app(TenantContext::class);
        if (! $platform && ! $this->personal($component)) {
            if ($tenant->isTechnician()) {
                abort_unless(in_array($method, [
                    'advanceStatus', 'openUpdateStatusModal', 'updateStatusWithNotes', 'isTerminalStatus',
                    'isBackwardStatusChange', 'nextPage', 'previousPage', 'gotoPage', 'setPage', 'resetPage',
                    'resetFilters', 'loadMore', 'markAsRead', 'markAllRead',
                ], true), 403);
            }
            if (in_array($method, ['resetPassword', 'createTechnician', 'updateTechnician', 'toggleStatus',
                'submitCashIn', 'submitExpense', 'updateStore', 'saveCroppedLogo', 'removeLogo'], true)) {
                abort_unless($tenant->isOwner(), 403);
            }
            if (in_array($method, ['deleteOrder', 'voidPayment'], true)) {
                abort_unless($tenant->isOwner() || $tenant->getMembership()?->hasPermission(
                    $method === 'deleteOrder' ? 'orders.delete' : 'payments.void'
                ), 403);
            }
        }

        $actor = $this->actor($component);
        $action = class_basename($component).'.'.$method;
        $key = 'dashboard:'.$actor.':'.$action;
        [$limit, $seconds] = match ($method) {
            'resetPassword', 'sendPasswordReset', 'createTicket' => [3, 900],
            'scanNow' => [2, 60],
            'exportExcel', 'exportOrders', 'generateInvoice', 'createStore' => [5, 60],
            'syncMidtransStatus', 'syncPayment', 'payWithMidtrans' => [10, 60],
            'recordPayment', 'voidPayment', 'sendReply', 'submitCashIn', 'submitExpense' => [15, 60],
            'saveCroppedAvatar', 'saveCroppedLogo', '_startUpload' => [20, 60],
            default => [30, 60],
        };

        $count = RateLimiter::hit($key, $seconds);
        if ($count > $limit) {
            if ($count === $limit + 1) {
                Log::warning('Dashboard action throttled', compact('actor', 'action'));
            }
            $component->dispatch('toast', ['type' => 'error', 'title' => 'Permintaan dibatasi',
                'message' => 'Coba lagi dalam '.RateLimiter::availableIn($key).' detik.']);
            $stop();

            return;
        }

        $sensitive = in_array($method, self::SENSITIVE, true)
            || ($platform && in_array($method, ['saveAnnouncement', 'savePromo', 'toggleActive', 'deleteDevice'], true));
        $captcha = in_array($method, ['createTicket', 'sendReply', 'createStore'], true)
            && $count >= ($method === 'sendReply' ? 8 : 3)
            && app(Turnstile::class)->enabled() && session('dashboard_captcha_until', 0) < now()->timestamp;

        if (($sensitive && session('auth.password_confirmed_at', 0) < now()->subMinutes(10)->timestamp) || $captcha) {
            session()->put('dashboard_confirmation', ['user' => auth()->id(), 'captcha' => $captcha]);
            RateLimiter::decrement($key);
            $component->dispatch('confirm-dashboard-action')->to(ConfirmAction::class);
            $stop();

            return;
        }

        if (in_array($method, self::ONCE, true)) {
            $nonce = store($component)->get('dashboardNonce');
            abort_unless($nonce && Cache::add('submitted:'.$nonce.':'.$method, true, now()->addDay()), 409);
        }

        if ($sensitive || in_array($method, self::ONCE, true) || str_starts_with($method, 'export')) {
            Log::info('Dashboard action requested', compact('actor', 'action'));
        }
    }
}
