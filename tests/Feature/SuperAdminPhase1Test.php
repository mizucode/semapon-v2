<?php

use App\Livewire\Auth\Login;
use App\Livewire\Auth\VerifyEmail;
use App\Livewire\SuperAdmin\StoreManager;
use App\Livewire\SuperAdmin\SuperAdminActivityLogIndex;
use App\Livewire\SuperAdmin\UserManager;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\SuperAdminActivityLog;
use App\Models\User;
use App\Notifications\AccessCode;
use App\Services\SuperAdminService;
use App\Services\TenantContext;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    session()->put('auth.password_confirmed_at', now()->timestamp);
});

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(PlanSeeder::class);

    $this->superAdmin = User::factory()->create([
        'name' => 'Root Super Admin',
        'email' => 'root@semapon.test',
        'status' => 'active',
    ]);

    $this->platformStore = Store::factory()->create([
        'name' => 'SEMAPON Platform HQ',
        'slug' => 'platform-hq',
        'owner_id' => $this->superAdmin->id,
        'status' => 'active',
        'is_internal' => true,
        'plan' => 'pro',
    ]);

    StoreMembership::create([
        'store_id' => $this->platformStore->id,
        'user_id' => $this->superAdmin->id,
        'role' => 'super_admin',
        'status' => 'active',
    ]);

    $this->owner = User::factory()->create([
        'name' => 'Budi Owner',
        'email' => 'owner@tokohp.test',
        'status' => 'active',
    ]);

    $this->commercialStore = Store::factory()->create([
        'name' => 'Toko HP Maju',
        'slug' => 'toko-hp-maju',
        'owner_id' => $this->owner->id,
        'status' => 'active',
        'is_internal' => false,
        'plan' => 'business',
    ]);

    StoreMembership::create([
        'store_id' => $this->commercialStore->id,
        'user_id' => $this->owner->id,
        'role' => 'owner',
        'status' => 'active',
    ]);

    $this->technician = User::factory()->create([
        'name' => 'Rian Teknisi',
        'email' => 'tech@tokohp.test',
        'status' => 'active',
    ]);

    StoreMembership::create([
        'store_id' => $this->commercialStore->id,
        'user_id' => $this->technician->id,
        'role' => 'technician',
        'status' => 'active',
    ]);
});

test('super admin routes are accessible by super_admin and forbidden for other roles', function () {
    $routes = [
        'superadmin.dashboard',
        'superadmin.stores',
        'superadmin.users',
        'superadmin.devices',
        'superadmin.activity-logs',
        'superadmin.profile',
    ];

    foreach ($routes as $routeName) {
        app(TenantContext::class)->clear();
        $this->actingAs($this->superAdmin)
            ->get(route($routeName))
            ->assertStatus(200);

        app(TenantContext::class)->clear();
        $this->actingAs($this->owner)
            ->get(route($routeName))
            ->assertStatus(403);

        app(TenantContext::class)->clear();
        $this->actingAs($this->technician)
            ->get(route($routeName))
            ->assertStatus(403);
    }
});

test('super admin sees superadmin navigation instead of owner navigation', function () {
    $this->actingAs($this->superAdmin)
        ->get(route('superadmin.dashboard'))
        ->assertStatus(200)
        ->assertSee('Kelola Toko')
        ->assertSee('Kelola Pengguna')
        ->assertSee('Log Aktivitas')
        ->assertDontSee('Orderan Servis');
});

test('login redirects super admin to superadmin dashboard and records last_login_at', function () {
    Notification::fake();
    $login = Livewire::test(Login::class)
        ->set('email', $this->superAdmin->email)
        ->set('password', 'password')
        ->call('login')->assertRedirect(route('verification.notice', absolute: false));
    $this->assertGuest();
    Notification::assertSentTo($this->superAdmin, AccessCode::class);
    $code = Notification::sent($this->superAdmin, AccessCode::class)->first()->code;
    $login = Livewire::test(VerifyEmail::class);
    $login->set('code', '000000')->call('verifyCode')->assertHasErrors('code');
    $this->assertGuest();
    $login->set('code', $code)->call('verifyCode')
        ->assertRedirect(route('superadmin.dashboard', absolute: false));

    expect($this->superAdmin->fresh()->last_login_at)->not->toBeNull();
});

test('login redirects store owner to tenant dashboard', function () {
    Livewire::test(Login::class)
        ->set('email', $this->owner->email)
        ->set('password', 'password')
        ->call('login')
        ->assertRedirect(route('dashboard', absolute: false));
});

test('platform overview excludes internal platform store from tenant count and mrr', function () {
    $overview = app(SuperAdminService::class)->getPlatformOverview();

    expect($overview['total_tenants'])->toBe(1)
        ->and($overview['active_tenants'])->toBe(1)
        ->and((float) $overview['mrr'])->toBe(0.0);
});

test('super admin can search, view detail, save internal notes, suspend and reactivate store with audit log', function () {
    $this->actingAs($this->superAdmin);

    Livewire::test(StoreManager::class)
        ->assertSee('Toko HP Maju')
        ->assertDontSee('SEMAPON Platform HQ')
        ->call('viewStore', $this->commercialStore->id)
        ->set('internalNotes', 'Pelanggan prioritas uji coba.')
        ->call('saveInternalNotes')
        ->call('closeDetailModal')
        ->call('openStatusModal', $this->commercialStore->id, 'suspend')
        ->set('statusReason', 'abc')
        ->call('confirmStatusChange')
        ->assertHasErrors(['statusReason'])
        ->set('statusReason', 'Pelanggaran ketentuan layanan uji')
        ->call('confirmStatusChange');

    expect($this->commercialStore->fresh()->status)->toBe('suspended')
        ->and($this->commercialStore->fresh()->internal_notes)->toBe('Pelanggan prioritas uji coba.');

    $suspendLog = SuperAdminActivityLog::where('action', 'store.suspended')->first();
    expect($suspendLog)->not->toBeNull()
        ->and($suspendLog->reason)->toBe('Pelanggaran ketentuan layanan uji')
        ->and($suspendLog->before_state)->toBe(['status' => 'active'])
        ->and($suspendLog->after_state)->toBe(['status' => 'suspended']);

    Livewire::test(StoreManager::class)
        ->call('openStatusModal', $this->commercialStore->id, 'reactivate')
        ->call('confirmStatusChange')->assertHasErrors(['statusReason'])
        ->set('statusReason', 'Masalah selesai')
        ->call('confirmStatusChange');

    expect($this->commercialStore->fresh()->status)->toBe('active');
    expect(SuperAdminActivityLog::where('action', 'store.reactivated')->exists())->toBeTrue();
});

test('super admin can manage users, revoke sessions, send password reset, and cannot suspend self', function () {
    $this->actingAs($this->superAdmin);

    DB::table('sessions')->insert([
        'id' => 'sess-test-123',
        'user_id' => $this->technician->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'PestTest',
        'payload' => base64_encode('test'),
        'last_activity' => time(),
    ]);

    Livewire::test(UserManager::class)
        ->assertSee($this->technician->email)
        ->call('openStatusModal', $this->superAdmin->id, 'suspend')
        ->assertSet('showStatusModal', false)
        ->call('revokeSessions', $this->technician->id)
        ->call('sendPasswordReset', $this->technician->id)
        ->call('openStatusModal', $this->technician->id, 'suspend')
        ->set('statusReason', 'Akun teknisi resign')
        ->call('confirmStatusChange');

    expect(DB::table('sessions')->where('user_id', $this->technician->id)->count())->toBe(0)
        ->and($this->technician->fresh()->status)->toBe('suspended');

    $logActions = SuperAdminActivityLog::pluck('action')->all();
    expect($logActions)->toContain('user.sessions_revoked')
        ->toContain('user.password_reset_sent')
        ->toContain('user.suspended');
});

test('super admin activity log index filters by action and search', function () {
    $this->actingAs($this->superAdmin);

    app(SuperAdminService::class)->suspendStore($this->commercialStore, 'Tagihan menunggak', $this->superAdmin);

    Livewire::test(SuperAdminActivityLogIndex::class)
        ->set('actionFilter', 'store.suspended')
        ->assertSee('Tagihan menunggak')
        ->set('actionFilter', 'user.suspended')
        ->assertDontSee('Tagihan menunggak');
});

test('pre-existing superadmin sessions must complete verification', function () {
    $this->withSession([auth()->guard('web')->getName() => $this->superAdmin->id])
        ->get(route('superadmin.dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});
