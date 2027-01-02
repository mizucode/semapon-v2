<?php

use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\PrivateStoreFileController;
use App\Http\Controllers\Webhook\MidtransWebhookController;
use App\Http\Middleware\ResolveTenant;
use App\Livewire\ActivityLog\ActivityLogIndex;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Auth\VerifyEmail;
use App\Livewire\Customer\CustomerDetail;
use App\Livewire\Customer\CustomerIndex;
use App\Livewire\Dashboard\TenantDashboard;
use App\Livewire\Finance\FinanceIndex;
use App\Livewire\Inventory\ProductCategoryIndex;
use App\Livewire\Inventory\ProductIndex;
use App\Livewire\Inventory\ProductTypeIndex;
use App\Livewire\Mobile\MobileMenu;
use App\Livewire\Notification\NotificationList;
use App\Livewire\Order\CreateOrder;
use App\Livewire\Order\EditOrder;
use App\Livewire\Order\OrderDetail;
use App\Livewire\Order\OrderIndex;
use App\Livewire\Order\PrintReceipt;
use App\Livewire\Profile\UserProfile;
use App\Livewire\Report\ReportDashboard;
use App\Livewire\Service\ServiceCatalog;
use App\Livewire\Service\ServiceCategoryIndex;
use App\Livewire\Store\CreateStore;
use App\Livewire\Store\StoreSettings;
use App\Livewire\Subscription\SubscriptionManager;
use App\Livewire\SuperAdmin\AnnouncementManager;
use App\Livewire\SuperAdmin\DeviceCatalogManager;
use App\Livewire\SuperAdmin\InvoiceManager;
use App\Livewire\SuperAdmin\PaymentManager;
use App\Livewire\SuperAdmin\PlanLimitSettings;
use App\Livewire\SuperAdmin\PlanManager;
use App\Livewire\SuperAdmin\PlatformAnalytics;
use App\Livewire\SuperAdmin\PlatformSettingsManager;
use App\Livewire\SuperAdmin\PromoManager;
use App\Livewire\SuperAdmin\StoreManager;
use App\Livewire\SuperAdmin\SubscriptionConsole;
use App\Livewire\SuperAdmin\SuperAdminActivityLogIndex;
use App\Livewire\SuperAdmin\SuperAdminDashboard;
use App\Livewire\SuperAdmin\SystemMonitor;
use App\Livewire\SuperAdmin\TicketManager;
use App\Livewire\SuperAdmin\UserManager;
use App\Livewire\Support\StoreTicketIndex;
use App\Livewire\Technician\TechnicianIndex;
use App\Livewire\Tracking\PublicTracking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        if (Auth::user()->isSuperAdmin()) {
            return redirect()->route('superadmin.dashboard');
        }

        return redirect()->route('dashboard');
    }

    return view('welcome');
})->name('home');

Route::view('/bantuan', 'help')->name('help');
Route::view('/ketentuan-layanan', 'terms')->name('terms');
Route::view('/kebijakan-privasi', 'privacy')->name('privacy');

// Public Payment Gateway Webhooks (Signature-verified, idempotent)
Route::post('/webhooks/midtrans', MidtransWebhookController::class)
    ->name('webhooks.midtrans');

// Public Service Tracking (No authentication required, rate-limited)
Route::get('/documents/orders/{order}/{digest}', [PrivateStoreFileController::class, 'orderDocument'])
    ->where('digest', '[a-f0-9]{64}')->middleware('throttle:120,1')->name('documents.order');

Route::view('/lacak', 'tracking-lookup')->name('tracking.lookup');
Route::get('/track/{token}', PublicTracking::class)
    ->middleware('throttle:60,1')
    ->name('tracking.show');

Route::middleware('throttle:15,1')->prefix('auth/google')->name('google.')->group(function () {
    Route::get('/', [GoogleAuthController::class, 'redirect'])->middleware('guest')->name('redirect');
    Route::post('/link', [GoogleAuthController::class, 'link'])->middleware(['auth', 'throttle:5,1'])->name('link');
    Route::get('/callback', [GoogleAuthController::class, 'callback'])->name('callback');
});

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/verify-email', VerifyEmail::class)->name('verification.notice');
    Route::get('/register', Register::class)->name('register');
    Route::get('/forgot-password', ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', ResetPassword::class)->name('password.reset');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::get('/documents/tickets/{message}', [PrivateStoreFileController::class, 'attachment'])->name('documents.ticket');
    Route::get('/documents/invoices/{invoice}', [PrivateStoreFileController::class, 'proof'])->name('documents.proof');

    // Store onboarding (accessible before tenant is resolved)
    Route::get('/stores/create', CreateStore::class)->name('stores.create');

    // Logout
    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');

    // Super Admin Platform Routes (No tenant scope required)
    Route::middleware('role:super_admin')->prefix('superadmin')->name('superadmin.')->group(function () {
        Route::get('/dashboard', SuperAdminDashboard::class)->name('dashboard');
        Route::get('/analytics', PlatformAnalytics::class)->name('analytics');
        Route::get('/stores', StoreManager::class)->name('stores');
        Route::get('/users', UserManager::class)->name('users');
        Route::get('/subscriptions', SubscriptionConsole::class)->name('subscriptions');
        Route::get('/plans', PlanManager::class)->name('plans');
        Route::get('/plan-limit-settings', PlanLimitSettings::class)->name('plan-limit-settings');
        Route::get('/invoices', InvoiceManager::class)->name('invoices');
        Route::get('/payments', PaymentManager::class)->name('payments');
        Route::get('/promos', PromoManager::class)->name('promos');
        Route::get('/devices', DeviceCatalogManager::class)->name('devices');
        Route::get('/announcements', AnnouncementManager::class)->name('announcements');
        Route::get('/tickets', TicketManager::class)->name('tickets');
        Route::get('/activity-logs', SuperAdminActivityLogIndex::class)->name('activity-logs');
        Route::get('/monitoring', SystemMonitor::class)->name('monitoring');
        Route::get('/settings', PlatformSettingsManager::class)->name('settings');
        Route::get('/profile', UserProfile::class)->name('profile');
    });

    // Tenant Scoped Routes
    Route::middleware(ResolveTenant::class)->group(function () {
        Route::get('/dashboard', TenantDashboard::class)->name('dashboard');
        Route::get('/menu', MobileMenu::class)->name('menu');
        Route::view('/panduan', 'guide')->name('guide');

        Route::get('/profile', UserProfile::class)->name('profile');
        Route::get('/settings/store', StoreSettings::class)->middleware('role:owner')->name('settings.store');

        // Customer Management (Owner & Admin only)
        Route::get('/customers', CustomerIndex::class)->middleware('role:owner,admin')->name('customers.index');
        Route::get('/customers/{id}', CustomerDetail::class)->middleware('role:owner,admin')->name('customers.show');

        // Service Catalog (Read-only for Technician, CRUD for Owner & Admin)
        Route::get('/services', ServiceCatalog::class)->name('services.index');
        Route::get('/services/categories', ServiceCategoryIndex::class)->middleware('role:owner,admin')->name('services.categories');

        // Service Orders
        Route::get('/orders', OrderIndex::class)->name('orders.index');
        Route::get('/orders/create', CreateOrder::class)->middleware('role:owner,admin')->name('orders.create');
        Route::get('/orders/{id}', OrderDetail::class)->name('orders.show');
        Route::get('/orders/{id}/edit', EditOrder::class)->middleware('role:owner,admin')->name('orders.edit');
        Route::get('/orders/{id}/print', PrintReceipt::class)->name('orders.print');

        // Inventory & Spareparts (Read-only for Technician, CRUD for Owner & Admin)
        Route::get('/inventory', ProductIndex::class)->name('inventory.index');
        Route::get('/inventory/categories', ProductCategoryIndex::class)->middleware('role:owner,admin')->name('inventory.categories');
        Route::get('/inventory/types', ProductTypeIndex::class)->middleware('role:owner,admin')->name('inventory.types');

        // Finances & Cash Ledger (Owner only)
        Route::get('/finances', FinanceIndex::class)->middleware('role:owner')->name('finances.index');
        Route::get('/finances/income', FinanceIndex::class)->middleware('role:owner')->name('finances.income');
        Route::get('/finances/expenses', FinanceIndex::class)->middleware('role:owner')->name('finances.expenses');

        // Reports & Analytics (Owner only)
        Route::get('/reports', ReportDashboard::class)->middleware('role:owner')->name('reports.index');
        Route::get('/reports/technicians', ReportDashboard::class)->middleware('role:owner')->name('reports.technicians');
        Route::get('/reports/inventory', ReportDashboard::class)->middleware('role:owner')->name('reports.inventory');
        Route::get('/reports/cash-flow', ReportDashboard::class)->middleware('role:owner')->name('reports.financial');

        // Reminders & Notifications (Owner & Admin only)
        Route::get('/notifications', NotificationList::class)->middleware('role:owner,admin')->name('notifications.index');

        // Subscriptions & Plans (Owner only)
        Route::get('/subscriptions', SubscriptionManager::class)->middleware('role:owner')->name('subscriptions.index');

        // Support Tickets (Owner & Admin)
        Route::get('/support/tickets', StoreTicketIndex::class)->middleware('role:owner,admin')->name('support.tickets');

        // Technician Management (Owner only)
        Route::get('/technicians', TechnicianIndex::class)->middleware('role:owner')->name('technicians.index');

        // Activity Logs (Owner only)
        Route::get('/activity-logs', ActivityLogIndex::class)->middleware('role:owner')->name('activity-logs.index');
    });
});
