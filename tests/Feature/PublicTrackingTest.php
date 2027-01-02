<?php

use App\Livewire\Tracking\PublicTracking;
use App\Models\Customer;
use App\Models\CustomerDevice;
use App\Models\ServiceOrder;
use App\Models\Store;
use App\Models\User;
use App\Services\TrackingTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->store = Store::factory()->create([
        'name' => 'Dokter Gadget',
        'slug' => 'dokter-gadget',
        'owner_id' => $this->owner->id,
        'phone' => '081122334455',
    ]);

    $this->customer = Customer::create([
        'store_id' => $this->store->id,
        'name' => 'Siti Aminah',
        'phone' => '089876543210',
        'address' => 'Jl. Merdeka No. 12',
    ]);

    $this->device = CustomerDevice::create([
        'store_id' => $this->store->id,
        'customer_id' => $this->customer->id,
        'device_type' => 'smartphone',
        'brand' => 'Apple',
        'model' => 'iPhone 13',
        'color' => 'Midnight Blue',
        'imei' => '351234567890123',
        'passcode' => '998877_SECRET_PIN',
    ]);

    $this->order = ServiceOrder::create([
        'store_id' => $this->store->id,
        'customer_id' => $this->customer->id,
        'customer_device_id' => $this->device->id,
        'order_number' => 'ORD-202611-7777',
        'status' => 'waiting_approval',
        'complaints' => 'Baterai cepat habis dan kembung',
        'estimated_cost' => 350000,
        'total_cost' => 350000,
        'paid_amount' => 0,
        'created_by' => $this->owner->id,
        'passcode' => '998877_SECRET_PIN',
    ]);
});

test('guest sees phone verification gate before accessing order details', function () {
    $token = $this->order->tracking_token;

    $response = $this->get(route('tracking.show', $token));
    $response->assertStatus(200);
    $response->assertSee('Verifikasi Akses Pelacakan');
    $response->assertDontSee('Navigasi utama');
    $response->assertSee('Didukung oleh');
    $response->assertSee(route('tracking.lookup'));
    $response->assertDontSee('Rincian Biaya');
    $response->assertSee('ORD-202611-7777');
    $response->assertSee('Dokter Gadget');
    $response->assertDontSee('Siti Aminah');
    $response->assertDontSee('089876543210');
    $response->assertDontSee('iPhone 13');
    $response->assertDontSee('998877_SECRET_PIN');
});

test('guest can unlock tracking with last 4 digits or full phone number and never sees passcode', function () {
    $this->order->items()->create([
        'store_id' => $this->store->id,
        'name' => 'Ganti Baterai iPhone 13',
        'price' => 350000,
    ]);

    Livewire::test(PublicTracking::class, ['token' => $this->order->order_number])
        ->set('phoneVerification', '9999')
        ->call('verifyPhone')
        ->assertSet('isVerified', false)
        ->assertSee('Nomor HP tidak cocok')
        ->set('phoneVerification', '3210')
        ->call('verifyPhone')
        ->assertSet('isVerified', true)
        ->assertSee('ORD-202611-7777')
        ->assertSee('Siti Aminah')
        ->assertSee('+62 898-7654-3210')
        ->assertSee('https://wa.me/6281122334455', false)
        ->assertSee('iPhone 13')
        ->assertSeeInOrder(['Riwayat Servis', 'Rincian Biaya'])
        ->assertDontSee('Lacak order lain')
        ->assertDontSee('998877_SECRET_PIN');
});

test('guest can unlock tracking with +62 formatted full phone number', function () {
    Livewire::test(PublicTracking::class, ['token' => $this->order->tracking_token])
        ->set('phoneVerification', '+62 898-7654-3210')
        ->call('verifyPhone')
        ->assertSet('isVerified', true)
        ->assertSee('Siti Aminah');
});

test('phone verification rate limits after 5 failed attempts', function () {
    $component = Livewire::test(PublicTracking::class, ['token' => $this->order->tracking_token]);

    for ($i = 0; $i < 5; $i++) {
        $component->set('phoneVerification', '0000')->call('verifyPhone');
    }

    $component->set('phoneVerification', '3210')
        ->call('verifyPhone')
        ->assertSet('isVerified', false)
        ->assertSee('Terlalu banyak percobaan salah');
});

test('public tracking page includes noindex robots tag', function () {
    $token = $this->order->tracking_token;

    $response = $this->get(route('tracking.show', $token));
    $response->assertStatus(200);
    $response->assertSee('noindex, nofollow', false);
});

test('waiting approval status shows read-only notice to contact store admin without action buttons', function () {
    $token = $this->order->tracking_token;

    Livewire::test(PublicTracking::class, ['token' => $token])
        ->set('phoneVerification', '3210')
        ->call('verifyPhone')
        ->assertSee('Menunggu Konfirmasi Persetujuan Biaya')
        ->assertSee('hubungi admin toko')
        ->assertDontSee('Setujui & Lanjutkan Perbaikan')
        ->assertDontSee('Batalkan Servis');
});

test('invalid or nonexistent token displays error message', function () {
    $response = $this->get(route('tracking.show', 'completely-invalid-random-token-here'));
    $response->assertStatus(200);
    $response->assertSee('Tautan Pelacakan Tidak Valid');
    $response->assertSee('Lacak Ulang Servis');
    $response->assertSee('noindex, nofollow', false);
});

test('revoked tracking token cannot be used', function () {
    $tokenService = app(TrackingTokenService::class);
    $tokenData = $tokenService->generateToken($this->order);
    $plainToken = $tokenData['plain_token'];

    $tokenData['token']->revoke();

    $resolved = $tokenService->resolveOrder($plainToken);
    expect($resolved)->toBeNull();
});

test('expired tracking token cannot be used', function () {
    $tokenService = app(TrackingTokenService::class);
    $tokenData = $tokenService->generateToken($this->order, validDays: -1);
    $plainToken = $tokenData['plain_token'];

    $resolved = $tokenService->resolveOrder($plainToken);
    expect($resolved)->toBeNull();
});

test('tracking requires a current token even for printed order numbers', function (string $field) {
    $this->order->trackingTokens()->update([$field => now()->subMinute()]);

    foreach ([$this->order->tracking_token, $this->order->order_number] as $identifier) {
        $this->get(route('tracking.show', $identifier))
            ->assertOk()->assertSee('Tautan Pelacakan Tidak Valid')->assertDontSee($this->customer->name);
    }
})->with(['expires_at', 'revoked_at']);

test('tracking expires during a session and rechecks revoked access on updates', function () {
    $page = Livewire::test(PublicTracking::class, ['token' => $this->order->tracking_token])
        ->set('phoneVerification', '3210')->call('verifyPhone')->assertSee($this->customer->name);

    $this->travel(16)->minutes();
    $page->call('$refresh')->assertSet('isVerified', false)->assertDontSee($this->customer->name);
    $page->set('phoneVerification', '3210')->call('verifyPhone')->assertSee($this->customer->name);
    $this->order->trackingTokens()->update(['revoked_at' => now()]);
    $page->call('$refresh')->assertSee('Tautan Pelacakan Tidak Valid')->assertDontSee($this->customer->name);
});

test('tracking verification is server controlled', function () {
    Livewire::test(PublicTracking::class, ['token' => $this->order->tracking_token])
        ->set('isVerified', true);
})->throws(CannotUpdateLockedPropertyException::class);

test('verified tracking escapes customer names', function () {
    $this->customer->update(['name' => 'Ana <b>Guest</b>']);

    Livewire::test(PublicTracking::class, ['token' => $this->order->tracking_token])
        ->set('phoneVerification', '3210')->call('verifyPhone')
        ->assertSee('Ana &lt;b&gt;Guest&lt;/b&gt;', false)->assertDontSee('Ana <b>Guest</b>', false);
});
