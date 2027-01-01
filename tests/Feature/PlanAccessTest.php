<?php

use App\Livewire\Dashboard\TenantDashboard;
use App\Livewire\Finance\FinanceIndex;
use App\Livewire\Inventory\ProductIndex;
use App\Livewire\Order\CreateOrder;
use App\Livewire\Order\OrderDetail;
use App\Livewire\Order\OrderIndex;
use App\Livewire\Report\ReportDashboard;
use App\Livewire\Service\ServiceCatalog;
use App\Livewire\Store\StoreSettings;
use App\Livewire\SuperAdmin\PlanManager;
use App\Livewire\Technician\TechnicianIndex;
use App\Models\Customer;
use App\Models\CustomerDevice;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceOrder;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\User;
use App\Services\PlanAccess;
use App\Services\TenantContext;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    session()->put('auth.password_confirmed_at', now()->timestamp);
});

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->owner = User::factory()->create();
    $this->store = Store::factory()->create(['owner_id' => $this->owner->id, 'plan' => 'free', 'trial_ends_at' => null]);
    $membership = StoreMembership::create(['store_id' => $this->store->id, 'role' => 'owner', 'status' => 'active', 'user_id' => $this->owner->id]);
    $this->actingAs($this->owner);
    session(['active_store_id' => $this->store->id]);
    app(TenantContext::class)->setStore($this->store, $membership);
    $this->free = $this->store->getPlanModel();
});

test('the shared plan dialog offers comparison only to owners', function () {
    $this->get(route('orders.index'))->assertOk()
        ->assertSee('id="plan-limit-title"', false)->assertSee('Bandingkan paket');
    $membership = app(TenantContext::class)->getMembership();
    $membership->update(['role' => 'admin']);
    $this->get(route('orders.index'))->assertOk()
        ->assertSee('Hubungi pemilik toko')->assertDontSee('Bandingkan paket');
});

test('super admin edits effective limits and flags without losing other settings or reseeding', function () {
    $admin = User::factory()->create();
    $hq = Store::factory()->create(['owner_id' => $admin->id, 'slug' => 'platform-hq', 'is_internal' => true]);
    $membership = StoreMembership::create(['store_id' => $hq->id, 'role' => 'super_admin', 'status' => 'active', 'user_id' => $admin->id]);
    $this->actingAs($admin);
    app(TenantContext::class)->setStore($hq, $membership);
    $this->free->update(['features' => ['other' => true]]);
    Livewire::test(PlanManager::class)->call('editPlan', $this->free->id)
        ->set('features.photos', -1)->call('savePlan')->assertHasErrors('features.photos')
        ->set('features.photos', 4)->set('features.services', '')->set('features.csv', false)
        ->set('max_orders_monthly', '8')->call('savePlan')->assertHasNoErrors();
    $this->seed(PlanSeeder::class);
    expect(PlanAccess::forStore($this->store))->toMatchArray(['photos' => 4, 'services' => null, 'csv' => false, 'other' => true])
        ->and($this->store->getMonthlyOrderLimit())->toBe(8);
});

test('free stores can preview WhatsApp and receipt customization but save only included settings', function () {
    $original = $this->store->settings;
    $page = Livewire::test(StoreSettings::class)
        ->assertSee("section = 'whatsapp'", false)
        ->assertSee('wire:click="loadDefaultWhatsappTemplate"', false)
        ->assertSee('Simpan Template WA')
        ->assertSee('Simpan Kustomisasi Pro')
        ->assertSee('x-model="previewPro"', false)
        ->set('activeSection', 'whatsapp')
        ->set('whatsapp_template', 'Halo {nama_pelanggan}')
        ->call('updateStore')
        ->assertDispatched('plan-limit', feature: 'whatsapp_template')
        ->assertNotDispatched('toast');

    $page->set('activeSection', 'receipt')
        ->set('receipt_header', 'Judul percobaan')
        ->set('receipt_footer', 'Catatan percobaan')
        ->set('receipt_theme_color', '#2563eb')
        ->assertSee('Judul percobaan')
        ->assertSee('Catatan percobaan')
        ->set('thermal_paper_width', 80)
        ->call('updateStore')->assertHasNoErrors();
    $settings = $this->store->fresh()->settings;
    expect($settings['thermal_paper_width'])->toBe(80);
    foreach (['whatsapp_template', 'receipt_header', 'receipt_footer', 'receipt_theme_color'] as $key) {
        expect($settings[$key] ?? null)->toBe($original[$key] ?? null);
    }

    $this->free->update(['features' => ['receipt_header' => true, 'whatsapp_template' => true]]);
    $page->call('updateStore')->assertHasNoErrors()
        ->assertDontSee('Simpan Template WA')
        ->assertSee('Simpan Kustomisasi Pro');
    expect($this->store->fresh()->settings)->toMatchArray([
        'receipt_header' => 'Judul percobaan',
        'whatsapp_template' => 'Halo {nama_pelanggan}',
        'receipt_footer' => $original['receipt_footer'],
    ]);
});

test('pro stores can save the customized message and receipt', function () {
    $this->store->update(['plan' => 'pro', 'subscription_ends_at' => now()->addMonth()]);
    Livewire::test(StoreSettings::class)
        ->assertDontSee('Simpan Kustomisasi Pro')
        ->assertDontSee('Simpan Template WA')
        ->set('activeSection', 'whatsapp')
        ->set('whatsapp_template', 'Halo {nama_pelanggan}')
        ->set('receipt_theme_color', '#059669')
        ->call('updateStore')->assertHasNoErrors();
    expect($this->store->fresh()->settings)->toMatchArray([
        'whatsapp_template' => 'Halo {nama_pelanggan}', 'receipt_theme_color' => '#059669',
    ]);
});

test('expired stores use free rights while retaining previous settings and records', function () {
    $this->store->update(['plan' => 'business', 'subscription_ends_at' => now()->subDays(10), 'settings' => ['receipt_header' => 'Lama', 'whatsapp_template' => 'Lama']]);
    expect($this->store->getTechnicianLimit())->toBe(1);
    Livewire::test(StoreSettings::class)->set('receipt_header', 'Baru')->set('whatsapp_template', 'Baru')->call('updateStore')->assertHasNoErrors();
    expect($this->store->fresh()->settings)->toMatchArray(['receipt_header' => 'Lama', 'whatsapp_template' => 'Lama']);
    $this->store->update(['subscription_ends_at' => now()->addDay()]);
    expect(PlanAccess::forStore($this->store)['photos'])->toBe(15);
});

test('dashboard checks the latest monthly quota before navigating to intake', function () {
    $dashboard = Livewire::test(TenantDashboard::class)->assertSee('Tambah Servis')->assertSee('data-lucide="plus"', false);
    $this->free->update(['max_orders_monthly' => 0]);
    $dashboard->call('startOrder')->assertNoRedirect()->assertSee('data-lucide="lock"', false)
        ->assertDispatched('plan-limit', feature: 'orders', limit: 0)->assertNotDispatched('toast');

    $dashboard->assertSee("feature: 'orders', limit: 0", false);
    $form = Livewire::test(CreateOrder::class)->assertSee("feature: 'orders', limit: 0", false)
        ->assertSee('data-lucide="lock"', false)->assertDontSee('wire:submit="storeOrder"', false);
    $orders = Livewire::test(OrderIndex::class);
    expect(substr_count($orders->html(), 'data-lucide="lock"'))->toBe(3);
    $orders->call('startOrder')->assertNoRedirect()->assertDispatched('plan-limit', feature: 'orders', limit: 0);

    $this->free->update(['max_orders_monthly' => null]);
    $form->call('$refresh')->assertSee('wire:submit="storeOrder"', false);
    $orders->call('$refresh')->assertDontSee('data-lucide="lock"', false);
    $dashboard->call('startOrder')->assertRedirect(route('orders.create'));
});

test('add actions show only the plan dialog when full and open the form when capacity returns', function (string $component, string $action, string $modal, string $feature) {
    $this->free->update(['features' => ['products' => 0, 'services' => 0], 'max_technicians' => 0]);
    $page = Livewire::test($component);
    expect(substr_count($page->html(), 'data-lucide="lock"'))->toBe(3);
    $page->call($action)
        ->assertSet($modal, false)->assertHasNoErrors()
        ->assertDispatched('plan-limit', feature: $feature, limit: 0)->assertNotDispatched('toast');

    $this->free->update(['features' => ['products' => null, 'services' => null], 'max_technicians' => 1]);
    $page->call($action)->assertDontSee('data-lucide="lock"', false)->assertSet($modal, true)->assertNotDispatched('plan-limit');

    $this->free->update(['features' => ['products' => 0, 'services' => 0], 'max_technicians' => 0]);
    $page->call('$refresh')->assertSee("feature: '$feature', limit: 0", false);
})->with([
    [ProductIndex::class, 'openCreateModal', 'showProductModal', 'products'],
    [ServiceCatalog::class, 'openCreateServiceModal', 'showServiceModal', 'services'],
    [TechnicianIndex::class, 'openCreateModal', 'showCreateModal', 'technicians'],
]);

test('catalog limits apply to creation and reactivation but allow editing existing items', function () {
    $this->free->update(['features' => ['products' => 1, 'services' => 0]]);
    Livewire::test(ProductIndex::class)->set('name', 'LCD')->call('saveProduct')->assertHasNoErrors()
        ->call('openCreateModal')->assertSet('showProductModal', false)->assertSee('data-lucide="lock"', false)->assertDispatched('plan-limit', feature: 'products', limit: 1)
        ->set('name', 'USB')->call('saveProduct')->assertHasErrors('products')
        ->call('openEditModal', Product::firstOrFail()->id)->assertSee('wire:model="is_active"', false)->set('name', 'LCD B')->call('saveProduct')->assertHasNoErrors();
    $product = Product::firstOrFail();
    $product->update(['is_active' => false]);
    $this->free->update(['features' => ['products' => 0, 'services' => 0]]);
    Livewire::test(ProductIndex::class)->call('openEditModal', $product->id)
        ->assertSee("feature: 'products', limit: 0", false)->assertDontSee('wire:model="is_active"', false)
        ->set('is_active', true)->call('saveProduct')->assertHasErrors('products');
    $service = Service::create(['name' => 'Ganti layar', 'price' => 10000, 'is_active' => false]);
    Livewire::test(ServiceCatalog::class)->call('editService', $service->id)
        ->assertSee("feature: 'services', limit: 0", false)->assertDontSee('id="s_is_active"', false)
        ->call('toggleServiceStatus', $service->id)->assertHasErrors('services')->assertDispatched('plan-limit');
    expect($service->fresh()->is_active)->toBeFalse();
});

test('excel quota is shared across actions and resets next month without charging failed generation', function () {
    expect(PlanAccess::excel($this->store, true, fn () => 'full'))->toBeNull();
    expect(fn () => PlanAccess::excel($this->store, false, fn () => ''))->toThrow(RuntimeException::class);
    Livewire::test(FinanceIndex::class)
        ->assertSee('data-lucide="lock"', false)
        ->call('exportExcel')->assertDispatched('plan-limit', feature: 'full_excel', limit: null);
    Livewire::test(ReportDashboard::class)
        ->assertSee('data-lucide="download"', false)
        ->assertSee("feature: 'report_days', limit: 31", false)
        ->call('exportExcel')->assertFileDownloaded()
        ->assertSee('data-lucide="lock"', false)
        ->assertSee('data-lucide="file-spreadsheet"', false)
        ->call('exportExcel')->assertDispatched('plan-limit', feature: 'excel', limit: 1);
    $this->free->update(['features' => ['full_excel' => true, 'csv' => false]]);
    Livewire::test(FinanceIndex::class)->assertSee('data-lucide="lock"', false)
        ->call('exportExcel')->assertDispatched('plan-limit', feature: 'excel', limit: 1);
    $report = Livewire::test(ReportDashboard::class);
    expect(substr_count($report->html(), 'data-lucide="lock"'))->toBe(3);
    $report->call('exportOrders')->assertHasErrors('csv')->assertDispatched('plan-limit', feature: 'csv', limit: null);
    expect(PlanAccess::exportsUsed($this->store))->toBe(1);
    $this->travel(1)->months();
    expect(PlanAccess::exportsUsed($this->store))->toBe(0);
    Livewire::test(FinanceIndex::class)->assertSee("feature: 'report_days', limit: 31", false)
        ->assertSee('data-lucide="download"', false);
    $report->call('$refresh')->assertSee('data-lucide="download"', false)
        ->assertSee('data-lucide="lock"', false);
});

test('report period is bounded including both endpoints', function () {
    $this->free->update(['features' => ['report_days' => 3]]);
    foreach ([ReportDashboard::class, FinanceIndex::class] as $component) {
        Livewire::test($component)->assertSee("feature: 'report_days', limit: 3, infoOnly: true", false)
            ->set('endDate', today()->toDateString())->set('startDate', today()->subDays(10)->toDateString())
            ->assertSet('startDate', today()->subDays(2)->toDateString())->assertDispatched('plan-limit', feature: 'report_days', limit: 3);
    }
});

test('photos and payment attachments are limited without blocking further payments', function () {
    Storage::fake('public');
    Livewire::test(CreateOrder::class)->set('camera_photo', UploadedFile::fake()->image('one.jpg'))
        ->assertCount('device_photos', 1)->assertSee("feature: 'photos', limit: 1", false)
        ->assertSee('data-lucide="lock"', false)->assertDontSee('cameraInput.click()', false)->assertDontSee('galleryInput.click()', false)
        ->set('gallery_photos', [UploadedFile::fake()->image('two.jpg')])->assertCount('device_photos', 1)->assertDispatched('plan-limit', feature: 'photos', limit: 1);
    $customer = Customer::factory()->create(['store_id' => $this->store->id]);
    $device = CustomerDevice::create(['store_id' => $this->store->id, 'customer_id' => $customer->id, 'brand' => 'Vivo', 'model' => 'Y20']);
    $order = ServiceOrder::create(['store_id' => $this->store->id, 'customer_id' => $customer->id, 'customer_device_id' => $device->id, 'order_number' => 'QUOTA1', 'status' => 'in_progress', 'complaints' => 'LCD', 'total_cost' => 300000, 'created_by' => $this->owner->id]);
    $component = Livewire::test(OrderDetail::class, ['id' => $order->id]);
    foreach ([1, 2] as $i) {
        $component->call('openNewPaymentModal');
        if ($i === 2) {
            $component->assertSee("feature: 'order_proofs', limit: 1", false)->assertSee('data-lucide="lock"', false)->assertDontSee('wire:model="payment_proof"', false);
        }
        $component->set('payment_method', 'cash')->set('payment_amount', 10000)
            ->set('payment_proof', UploadedFile::fake()->image("proof$i.jpg"));
        if ($i === 1) {
            $component->assertSee('Tambah bukti lain')->assertSee("feature: 'payment_proofs', limit: 1", false)
                ->assertDontSee('wire:model="extraProofs"', false);
        }
        $component->call('recordPayment');
    }
    $component->assertHasErrors('order_proofs')->call('removePaymentProof')->call('recordPayment');
    expect($order->payments()->count())->toBe(2);
    $this->free->update(['features' => ['order_proofs' => 3, 'payment_proofs' => 2]]);
    $component->call('openNewPaymentModal')->set('payment_method', 'cash')->set('payment_amount', 20000)
        ->set('payment_proof', UploadedFile::fake()->image('first.jpg'))
        ->set('extraProofs', [UploadedFile::fake()->image('second.jpg')])->call('recordPayment')->assertHasNoErrors();
    $payment = $order->payments()->where('amount', 20000)->firstOrFail();
    expect($payment->proofPaths())->toHaveCount(2);
    $this->free->update(['features' => ['order_proofs' => 0, 'payment_proofs' => 0]]);
    $component->call('editPayment', $payment->id)->set('payment_notes', 'Koreksi')->call('recordPayment')->assertHasNoErrors();
    expect($payment->fresh()->proofPaths())->toBe($payment->proofPaths());
});
