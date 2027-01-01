<?php

use App\Livewire\Technician\TechnicianIndex;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Services\TenantContext;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    session()->put('auth.password_confirmed_at', now()->timestamp);
});

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('owner can view technicians index screen', function () {
    $owner = User::factory()->create();
    $store = Store::factory()->create(['owner_id' => $owner->id]);

    StoreMembership::create([
        'store_id' => $store->id,
        'user_id' => $owner->id,
        'role' => 'owner',
        'status' => 'active',
    ]);

    $response = $this->actingAs($owner)
        ->withSession(['active_store_id' => $store->id])
        ->get('/technicians');

    $response->assertStatus(200);
    $response->assertSee('Manajemen Teknisi');
});

test('owner can add a technician within plan limits', function () {
    $owner = User::factory()->create();
    $store = Store::factory()->create([
        'owner_id' => $owner->id,
        'plan' => 'business', // limit: 3 technicians
    ]);

    StoreMembership::create([
        'store_id' => $store->id,
        'user_id' => $owner->id,
        'role' => 'owner',
        'status' => 'active',
    ]);

    $tenantContext = app(TenantContext::class);
    $tenantContext->setStore($store);

    Livewire::actingAs($owner)
        ->test(TechnicianIndex::class)
        ->set('name', 'Bambang Teknisi')
        ->set('email', 'bambang@teknisi.com')
        ->set('phone', '081234445555')
        ->set('password', 'password123')
        ->set('specialization', 'Hardware / IC')
        ->set('commission_type', 'percentage')
        ->set('commission_rate', 35.0)
        ->call('createTechnician')
        ->assertDispatched('toast');

    $user = User::where('email', 'bambang@teknisi.com')->first();
    expect($user)->not->toBeNull();

    $tech = TechnicianProfile::where('user_id', $user->id)->first();
    expect($tech)->not->toBeNull();
    expect($tech->store_id)->toBe($store->id);
    expect($tech->specialization)->toBe('Hardware / IC');
    expect((float) $tech->commission_rate)->toBe(35.0);

    // Test commission calculation helper
    expect($tech->calculateCommission(100000))->toBe(35000.0);
});

test('starter plan restricts adding more than 1 active technician', function () {
    $owner = User::factory()->create();
    $store = Store::factory()->create([
        'owner_id' => $owner->id,
        'plan' => 'starter', // limit: 1 technician
    ]);

    StoreMembership::create([
        'store_id' => $store->id,
        'user_id' => $owner->id,
        'role' => 'owner',
        'status' => 'active',
    ]);

    $tenantContext = app(TenantContext::class);
    $tenantContext->setStore($store);

    // Add first technician
    $tech1User = User::factory()->create();
    $membership1 = StoreMembership::create([
        'store_id' => $store->id,
        'user_id' => $tech1User->id,
        'role' => 'technician',
        'status' => 'active',
    ]);
    TechnicianProfile::create([
        'store_id' => $store->id,
        'user_id' => $tech1User->id,
        'membership_id' => $membership1->id,
        'specialization' => 'All-Round',
        'commission_type' => 'percentage',
        'commission_rate' => 20,
    ]);

    expect($store->canAddTechnician())->toBeFalse();

    // Attempting to add 2nd technician should trigger error and fail
    Livewire::actingAs($owner)
        ->test(TechnicianIndex::class)
        ->set('name', 'Teknisi Kedua')
        ->set('email', 'kedua@teknisi.com')
        ->set('phone', '0899999999')
        ->set('password', 'password123')
        ->set('specialization', 'Software')
        ->set('commission_type', 'fixed')
        ->set('commission_rate', 50000)
        ->call('createTechnician')
        ->assertHasErrors(['general']);

    expect(User::where('email', 'kedua@teknisi.com')->exists())->toBeFalse();
});

test('owner can toggle technician status and reset password', function () {
    $owner = User::factory()->create();
    $store = Store::factory()->create(['owner_id' => $owner->id]);

    StoreMembership::create([
        'store_id' => $store->id,
        'user_id' => $owner->id,
        'role' => 'owner',
        'status' => 'active',
    ]);

    $tenantContext = app(TenantContext::class);
    $tenantContext->setStore($store);

    $techUser = User::factory()->create([
        'password' => Hash::make('old-password'),
    ]);
    $membership = StoreMembership::create([
        'store_id' => $store->id,
        'user_id' => $techUser->id,
        'role' => 'technician',
        'status' => 'active',
    ]);
    $tech = TechnicianProfile::create([
        'store_id' => $store->id,
        'user_id' => $techUser->id,
        'membership_id' => $membership->id,
        'specialization' => 'LCD',
        'commission_type' => 'percentage',
        'commission_rate' => 25,
    ]);

    Livewire::actingAs($owner)
        ->test(TechnicianIndex::class)
        ->call('toggleStatus', $tech->id)
        ->assertDispatched('toast');

    $membership->refresh();
    expect($membership->status)->toBe('inactive');

    // Reset password
    Livewire::actingAs($owner)
        ->test(TechnicianIndex::class)
        ->call('openResetPasswordModal', $tech->id)
        ->set('new_password', 'brand-new-pass123')
        ->call('resetPassword')
        ->assertDispatched('toast');

    $techUser->refresh();
    expect(Hash::check('brand-new-pass123', $techUser->password))->toBeTrue();
});

test('owner can add a salaried employee technician without commission', function () {
    $owner = User::factory()->create();
    $store = Store::factory()->create([
        'owner_id' => $owner->id,
        'plan' => 'business',
    ]);

    StoreMembership::create([
        'store_id' => $store->id,
        'user_id' => $owner->id,
        'role' => 'owner',
        'status' => 'active',
    ]);

    $tenantContext = app(TenantContext::class);
    $tenantContext->setStore($store);

    Livewire::actingAs($owner)
        ->test(TechnicianIndex::class)
        ->call('openCreateModal')
        ->set('name', 'Andi Karyawan')
        ->set('email', 'andi.karyawan@teknisi.com')
        ->set('phone', '081235556666')
        ->set('password', 'password123')
        ->set('specialization', 'Ganti LCD / Kaca')
        ->set('employment_type', 'salary')
        ->call('createTechnician')
        ->assertHasNoErrors()
        ->assertDispatched('toast')
        ->assertSee('Karyawan (Gaji)');

    $user = User::where('email', 'andi.karyawan@teknisi.com')->first();
    expect($user)->not->toBeNull();

    $tech = TechnicianProfile::where('user_id', $user->id)->first();
    expect($tech)->not->toBeNull();
    expect($tech->isSalaried())->toBeTrue();
    expect($tech->hasCommission())->toBeFalse();
    expect($tech->commission_type)->toBe('salary');
    expect((float) $tech->commission_rate)->toBe(0.0);
    expect($tech->calculateCommission(250000))->toBe(0.0);
});

test('owner can filter technicians by active and inactive status', function () {
    $owner = User::factory()->create();
    $store = Store::factory()->create([
        'owner_id' => $owner->id,
        'plan' => 'business',
    ]);

    StoreMembership::create([
        'store_id' => $store->id,
        'user_id' => $owner->id,
        'role' => 'owner',
        'status' => 'active',
    ]);

    $activeUser = User::factory()->create(['name' => 'Teknisi Aktif']);
    $activeMembership = StoreMembership::create([
        'store_id' => $store->id,
        'user_id' => $activeUser->id,
        'role' => 'technician',
        'status' => 'active',
    ]);
    TechnicianProfile::create([
        'store_id' => $store->id,
        'user_id' => $activeUser->id,
        'membership_id' => $activeMembership->id,
        'specialization' => 'All-Round',
        'commission_type' => 'salary',
        'commission_rate' => 0,
    ]);

    $inactiveUser = User::factory()->create(['name' => 'Teknisi Nonaktif']);
    $inactiveMembership = StoreMembership::create([
        'store_id' => $store->id,
        'user_id' => $inactiveUser->id,
        'role' => 'technician',
        'status' => 'inactive',
    ]);
    TechnicianProfile::create([
        'store_id' => $store->id,
        'user_id' => $inactiveUser->id,
        'membership_id' => $inactiveMembership->id,
        'specialization' => 'All-Round',
        'commission_type' => 'salary',
        'commission_rate' => 0,
    ]);

    app(TenantContext::class)->setStore($store);

    Livewire::actingAs($owner)
        ->test(TechnicianIndex::class)
        ->assertSee('Teknisi Aktif')
        ->assertSee('Teknisi Nonaktif')
        ->set('statusFilter', 'active')
        ->assertSee('Teknisi Aktif')
        ->assertDontSee('Teknisi Nonaktif')
        ->set('statusFilter', 'inactive')
        ->assertSee('Teknisi Nonaktif')
        ->assertDontSee('Teknisi Aktif')
        ->set('statusFilter', 'all')
        ->assertSee('Teknisi Aktif')
        ->assertSee('Teknisi Nonaktif');
});

test('owner can customize technician menu permissions and routes enforce them', function () {
    $owner = User::factory()->create();
    $store = Store::factory()->create([
        'owner_id' => $owner->id,
        'plan' => 'business',
    ]);

    StoreMembership::create([
        'store_id' => $store->id,
        'user_id' => $owner->id,
        'role' => 'owner',
        'status' => 'active',
    ]);

    $techUser = User::factory()->create(['name' => 'Teknisi Custom', 'phone' => '081234500001']);
    $techMembership = StoreMembership::create([
        'store_id' => $store->id,
        'user_id' => $techUser->id,
        'role' => 'technician',
        'status' => 'active',
    ]);
    $techProfile = TechnicianProfile::create([
        'store_id' => $store->id,
        'user_id' => $techUser->id,
        'membership_id' => $techMembership->id,
        'specialization' => 'Hardware',
        'commission_type' => 'salary',
        'commission_rate' => 0,
    ]);

    app(TenantContext::class)->setStore($store);

    // Owner edits technician: disable inventory, enable customers
    Livewire::actingAs($owner)
        ->test(TechnicianIndex::class)
        ->call('editTechnician', $techProfile->id)
        ->assertSet('menu_permissions', TechnicianProfile::DEFAULT_MENU_PERMISSIONS)
        ->set('menu_permissions', ['orders', 'services', 'customers'])
        ->call('updateTechnician')
        ->assertHasNoErrors();

    expect($techProfile->fresh()->menu_permissions)->toBe(['orders', 'services', 'customers']);

    // Verify route enforcement for this technician
    $this->actingAs($techUser)
        ->withSession(['active_store_id' => $store->id])
        ->get(route('inventory.index'))
        ->assertForbidden();

    $this->actingAs($techUser)
        ->withSession(['active_store_id' => $store->id])
        ->get(route('customers.index'))
        ->assertOk();
});

test('owner cannot create a technician with an email already registered in another store', function () {
    $existingUser = User::factory()->create(['email' => 'bagas31@gmail.com']);

    $owner = User::factory()->create();
    $store = Store::factory()->create([
        'owner_id' => $owner->id,
        'plan' => 'business',
    ]);

    StoreMembership::create([
        'store_id' => $store->id,
        'user_id' => $owner->id,
        'role' => 'owner',
        'status' => 'active',
    ]);

    app(TenantContext::class)->setStore($store);

    Livewire::actingAs($owner)
        ->test(TechnicianIndex::class)
        ->call('openCreateModal')
        ->set('name', 'Bagas')
        ->set('email', 'bagas31@gmail.com')
        ->set('phone', '081234567890')
        ->set('password', 'password123')
        ->call('createTechnician')
        ->assertHasErrors(['email' => 'unique']);

    expect(StoreMembership::where('store_id', $store->id)->where('user_id', $existingUser->id)->exists())->toBeFalse();
});
