<?php

use App\Livewire\SuperAdmin\AnnouncementManager;
use App\Livewire\SuperAdmin\PlanLimitSettings;
use App\Livewire\SuperAdmin\PlatformSettingsManager;
use App\Livewire\SuperAdmin\TicketManager;
use App\Livewire\Support\StoreTicketIndex;
use App\Models\PlatformAnnouncement;
use App\Models\PlatformSetting;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\SuperAdminActivityLog;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\PlanLimitCopy;
use App\Services\StoreRegistrationService;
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
    $this->seed(PlanSeeder::class);

    $this->superAdmin = User::factory()->create(['email' => 'sa-p5@semapon.test']);
    $this->platformStore = Store::factory()->create([
        'slug' => 'platform-hq',
        'owner_id' => $this->superAdmin->id,
        'is_internal' => true,
        'plan' => 'pro',
    ]);
    StoreMembership::create([
        'store_id' => $this->platformStore->id,
        'user_id' => $this->superAdmin->id,
        'role' => 'super_admin',
        'status' => 'active',
    ]);

    $this->ownerA = User::factory()->create(['email' => 'owner-a@semapon.test']);
    $this->storeA = Store::factory()->create([
        'name' => 'Toko A',
        'slug' => 'toko-a',
        'owner_id' => $this->ownerA->id,
        'plan' => 'business',
    ]);
    $this->membershipA = StoreMembership::create([
        'store_id' => $this->storeA->id,
        'user_id' => $this->ownerA->id,
        'role' => 'owner',
        'status' => 'active',
    ]);

    $this->ownerB = User::factory()->create(['email' => 'owner-b@semapon.test']);
    $this->storeB = Store::factory()->create([
        'name' => 'Toko B',
        'slug' => 'toko-b',
        'owner_id' => $this->ownerB->id,
        'plan' => 'starter',
    ]);
    $this->membershipB = StoreMembership::create([
        'store_id' => $this->storeB->id,
        'user_id' => $this->ownerB->id,
        'role' => 'owner',
        'status' => 'active',
    ]);
});

test('super admin phase 5 routes reject non-superadmin roles', function () {
    foreach (['superadmin.announcements', 'superadmin.tickets', 'superadmin.monitoring', 'superadmin.settings', 'superadmin.plan-limit-settings'] as $routeName) {
        app(TenantContext::class)->clear();
        $this->actingAs($this->superAdmin)->get(route($routeName))->assertStatus(200);

        app(TenantContext::class)->clear();
        $this->actingAs($this->ownerA)->get(route($routeName))->assertStatus(403);
    }
});

test('plan modal copy is validated, audited, and shared with storefronts only after saving', function () {
    $this->actingAs($this->superAdmin);
    $editor = Livewire::test(PlanLimitSettings::class)
        ->assertSee('Pratinjau langsung')
        ->set('copy.title', '  ')
        ->set('copy.labels.photos', str_repeat('x', 81))
        ->call('saveSettings')
        ->assertHasErrors(['copy.title', 'copy.labels.photos']);
    expect(PlatformSetting::find(PlanLimitCopy::KEY))->toBeNull();

    $editor->set('copy.title', 'Pilihan paket toko')
        ->set('copy.labels.photos', 'Foto masuk')
        ->set('copy.owner', 'Pesan pemilik toko')
        ->set('copy.compare', 'Lihat penawaran')
        ->set('copy.staff', 'Pesan khusus staf')
        ->call('saveSettings')->assertHasNoErrors()->assertDispatched('toast')
        ->call('restoreDefaults')->assertSet('copy.title', 'Batas paket toko');
    expect(PlanLimitCopy::current()['title'])->toBe('Pilihan paket toko')
        ->and(SuperAdminActivityLog::where('action', 'platform.plan_limit_copy_updated')->count())->toBe(1);
    Livewire::test(PlanLimitSettings::class)->assertSet('copy.labels.photos', 'Foto masuk');

    app(TenantContext::class)->clear();
    $this->actingAs($this->ownerA)->withSession(['active_store_id' => $this->storeA->id])
        ->get(route('orders.index'))->assertOk()
        ->assertSee('Pilihan paket toko')->assertSee('Foto masuk')
        ->assertSee('Pesan pemilik toko')->assertSee('Lihat penawaran');
    app(TenantContext::class)->clear();
    $this->membershipB->update(['role' => 'admin']);
    $this->actingAs($this->ownerB)->withSession(['active_store_id' => $this->storeB->id])
        ->get(route('orders.index'))->assertOk()
        ->assertSee('Pesan khusus staf')->assertDontSee('Lihat penawaran');
});

test('plan modal images can be previewed, replaced and removed without changing the active image before saving', function () {
    Storage::fake('public');
    $this->actingAs($this->superAdmin);
    $editor = Livewire::test(PlanLimitSettings::class)
        ->set('image', UploadedFile::fake()->create('file.pdf', 100, 'application/pdf'))->assertHasErrors('image')
        ->set('image', UploadedFile::fake()->image('large.jpg')->size(2049))->assertHasErrors('image')
        ->set('image', UploadedFile::fake()->image('banner.png', 400, 150))->assertHasNoErrors()
        ->assertSee('Ganti gambar');
    expect(PlanLimitCopy::current()['image_path'] ?? null)->toBeNull();
    $editor->call('saveSettings')->assertHasNoErrors();
    $first = PlanLimitCopy::current()['image_path'];
    Storage::disk('public')->assertExists($first);
    $editor->call('clearImage')->call('cancelImageChange')->set('copy.title', 'Gambar tetap')->call('saveSettings');
    expect(PlanLimitCopy::current()['image_path'])->toBe($first);
    $editor->set('image', UploadedFile::fake()->image('second.jpg'))->call('saveSettings')->assertHasNoErrors();
    $second = PlanLimitCopy::current()['image_path'];
    expect($second)->not->toBe($first);
    Storage::disk('public')->assertMissing($first)->assertExists($second);
    $this->blade('<x-plan-limit-modal :is-owner="false" />')->assertSee(asset('storage/'.$second), false);
    $editor->call('clearImage');
    Storage::disk('public')->assertExists($second);
    $editor->call('saveSettings')->assertHasNoErrors();
    expect(PlanLimitCopy::current()['image_path'])->toBeNull();
    Storage::disk('public')->assertMissing($second);
    $this->blade('<x-plan-limit-modal :is-owner="true" />')->assertDontSee('<img', false);
});

test('support tickets and attachments are strictly isolated per store and super admin can reply', function () {
    Storage::fake('local');

    // Store A creates ticket with attachment
    $this->actingAs($this->ownerA);
    app(TenantContext::class)->setStore($this->storeA, $this->membershipA);

    $file = UploadedFile::fake()->image('error-screen.png', 300, 300);

    Livewire::test(StoreTicketIndex::class)
        ->call('openCreateModal')
        ->set('subject', 'Kendala Cetak Nota Toko A')
        ->set('category', 'technical')
        ->set('priority', 'high')
        ->set('message', 'Printer bluetooth tidak terhubung.')
        ->set('attachment', $file)
        ->call('createTicket')
        ->assertHasNoErrors();

    $ticketA = SupportTicket::withoutGlobalScopes()->where('store_id', $this->storeA->id)->firstOrFail();
    $firstMsg = $ticketA->messages()->firstOrFail();
    expect($firstMsg->attachment_path)->toStartWith("ticket-attachments/{$this->storeA->id}/");
    Storage::disk('local')->assertExists($firstMsg->attachment_path);

    $url = route('documents.ticket', $firstMsg->id);
    $this->get($url)->assertOk();
    $this->app['auth']->logout();
    $this->get($url)->assertRedirect(route('login'));

    // Store B must NOT see Store A's ticket and cannot open it
    $this->actingAs($this->ownerB);
    app(TenantContext::class)->setStore($this->storeB, $this->membershipB);

    $this->get($url)->assertNotFound();
    Livewire::test(StoreTicketIndex::class)
        ->assertDontSee('Kendala Cetak Nota Toko A');

    Livewire::test(StoreTicketIndex::class)
        ->call('openTicket', $ticketA->id)
        ->assertNotFound();

    // Super Admin can view, reply, and resolve
    $this->actingAs($this->superAdmin);
    app(TenantContext::class)->clear();

    $this->get($url)->assertOk();
    Livewire::test(TicketManager::class)
        ->assertSee('Kendala Cetak Nota Toko A')
        ->call('openTicket', $ticketA->id)
        ->set('newStatus', 'resolved')
        ->set('replyMessage', 'Silakan perbarui firmware printer Anda.')
        ->call('sendReply')
        ->assertHasNoErrors();

    expect($ticketA->fresh()->status)->toBe('resolved')
        ->and($ticketA->messages()->where('is_staff_reply', true)->count())->toBe(1)
        ->and(SuperAdminActivityLog::where('action', 'ticket.replied')->exists())->toBeTrue();
});

test('announcements target specific plans accurately and log changes', function () {
    $this->actingAs($this->superAdmin);

    Livewire::test(AnnouncementManager::class)
        ->call('openCreateModal')
        ->set('title', 'Fitur Khusus Business')
        ->set('content', 'Laporan arus kas kini tersedia.')
        ->set('category', 'feature')
        ->set('target_plan_slug', 'business')
        ->call('saveAnnouncement')
        ->assertHasNoErrors();

    expect(PlatformAnnouncement::visibleForPlan('business')->count())->toBe(1)
        ->and(PlatformAnnouncement::visibleForPlan('starter')->count())->toBe(0)
        ->and(SuperAdminActivityLog::where('action', 'announcement.created')->exists())->toBeTrue();
});

test('system monitor displays real runtime info and platform settings save with audit log', function () {
    $this->actingAs($this->superAdmin)
        ->get(route('superadmin.monitoring'))
        ->assertStatus(200)
        ->assertSee('PHP '.PHP_VERSION);

    Livewire::test(PlatformSettingsManager::class)
        ->set('platform_name', 'SEMAPON Pro')
        ->set('support_whatsapp', '+62 812-3456-7890')
        ->set('default_trial_days', 21)
        ->assertDontSee('bank_account_number')
        ->set('grace_period_days', 9)
        ->set('maintenance_mode', true)
        ->set('maintenance_message', 'Pemeliharaan malam ini.')
        ->call('saveSettings')
        ->assertHasNoErrors();

    $store = app(StoreRegistrationService::class)->registerStore($this->ownerA, ['name' => 'Trial dari konfigurasi']);
    expect($store->trial_ends_at->toDateString())->toBe(now()->addDays(21)->toDateString())
        ->and($store->getGracePeriodDays())->toBe(9)
        ->and(SuperAdminActivityLog::where('action', 'platform.settings_updated')->firstOrFail()->after_state)->not->toHaveKey('bank_account_number');
    expect(PlatformSetting::getValue('platform_name'))->toBe('SEMAPON Pro')
        ->and(PlatformSetting::getValue('support_whatsapp'))->toBe('6281234567890')
        ->and(PlatformSetting::getValue('default_trial_days'))->toBe(21)
        ->and(PlatformSetting::getValue('maintenance_mode'))->toBeTrue()
        ->and(SuperAdminActivityLog::where('action', 'platform.settings_updated')->exists())->toBeTrue();
});

test('super admin can restrict Midtrans methods and restore dashboard defaults', function () {
    $this->actingAs($this->superAdmin);
    Livewire::test(PlatformSettingsManager::class)
        ->assertSee('Metode Pembayaran Midtrans')
        ->assertSet('useMidtransDefaults', true)
        ->set('useMidtransDefaults', false)
        ->call('saveSettings')->assertHasErrors('paymentMethods')
        ->set('paymentMethods', ['unknown'])->call('saveSettings')->assertHasErrors('paymentMethods.0')
        ->set('paymentMethods', ['bca_va', 'other_qris'])->call('saveSettings')->assertHasNoErrors();
    expect(PlatformSetting::getValue('midtrans_payment_methods'))->toBe('bca_va,other_qris');
    Livewire::test(PlatformSettingsManager::class)
        ->assertSet('useMidtransDefaults', false)
        ->assertSet('paymentMethods', ['bca_va', 'other_qris'])
        ->set('useMidtransDefaults', true)
        ->call('saveSettings')->assertHasNoErrors();
    expect(PlatformSetting::getValue('midtrans_payment_methods'))->toBe('');
});
