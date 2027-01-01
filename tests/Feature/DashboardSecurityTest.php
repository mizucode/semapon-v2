<?php

use App\Livewire\Auth\ConfirmAction;
use App\Livewire\Finance\FinanceIndex;
use App\Livewire\Notification\NotificationList;
use App\Livewire\Order\OrderDetail;
use App\Livewire\Profile\UserProfile;
use App\Livewire\Store\CreateStore;
use App\Livewire\Technician\TechnicianIndex;
use App\Livewire\Tracking\PublicTracking;
use App\Models\Customer;
use App\Models\CustomerDevice;
use App\Models\ServiceOrder;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Notifications\AccessCode;
use App\Notifications\EmailChanged;
use App\Services\ReportService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    Notification::fake();
    $this->owner = User::factory()->create(['status' => 'active']);
    $this->shop = Store::factory()->create(['owner_id' => $this->owner->id]);
    $this->membership = StoreMembership::create([
        'user_id' => $this->owner->id, 'store_id' => $this->shop->id, 'role' => 'owner', 'status' => 'active',
    ]);
    $this->actingAs($this->owner);
    session(['active_store_id' => $this->shop->id]);
    $this->photo = 'orders/'.$this->shop->id.'/unit.jpg';
    $customer = Customer::factory()->create(['store_id' => $this->shop->id, 'phone' => '081234569876']);
    $device = CustomerDevice::create(['customer_id' => $customer->id, 'store_id' => $this->shop->id, 'brand' => 'Test', 'model' => 'A']);
    $this->order = ServiceOrder::create([
        'store_id' => $this->shop->id, 'created_by' => $this->owner->id, 'customer_id' => $customer->id,
        'customer_device_id' => $device->id, 'status' => 'received', 'complaints' => 'Display', 'photos' => [$this->photo],
    ]);
});

test('owner must reconfirm before deleting an order and an incorrect password does not grant access', function () {
    $component = Livewire::test(OrderDetail::class, ['id' => $this->order->id])
        ->call('deleteOrder')->assertDispatched('confirm-dashboard-action');
    $this->assertModelExists($this->order);

    $dialog = Livewire::test(ConfirmAction::class)->call('open')
        ->set('password', 'incorrect')->call('confirm')->assertHasErrors('password');
    $component->call('deleteOrder')->assertDispatched('confirm-dashboard-action');
    $this->assertModelExists($this->order);

    $dialog->set('password', 'password')->call('confirm')->assertHasNoErrors();
    $component->call('deleteOrder')->assertRedirect();
    $this->assertModelMissing($this->order);
});

test('technician finance menu does not grant cashier write access', function () {
    $tech = User::factory()->create(['status' => 'active']);
    $membership = StoreMembership::create([
        'store_id' => $this->shop->id, 'user_id' => $tech->id, 'role' => 'technician', 'status' => 'active',
    ]);
    TechnicianProfile::create([
        'store_id' => $this->shop->id, 'user_id' => $tech->id, 'membership_id' => $membership->id, 'menu_permissions' => ['finances'],
    ]);
    app(TenantContext::class)->clear();
    $this->actingAs($tech)->get(route('finances.index'))->assertOk();
    Livewire::test(FinanceIndex::class)->set('cash_in_amount', 10000)->set('cash_in_desc', 'Test')
        ->call('submitCashIn')->assertForbidden();
    $this->assertDatabaseCount('cash_transactions', 0);
});

test('profile email only changes after password and new mailbox confirmation', function () {
    $old = $this->owner->email;
    $profile = Livewire::test(UserProfile::class)->set('phone', '081234567890')
        ->set('email', 'new@example.org')->call('updateProfile')->assertHasErrors('emailPassword')
        ->set('emailPassword', 'password')->call('updateProfile')->assertHasNoErrors();
    $code = Notification::sent(new AnonymousNotifiable, AccessCode::class)->first()->code;
    $profile->set('emailCode', '000000')->call('confirmEmail')->assertHasErrors('emailCode');
    expect($this->owner->fresh()->email)->toBe($old);
    $profile->set('emailCode', $code)->call('confirmEmail')->assertHasNoErrors();
    expect($this->owner->fresh()->email)->toBe('new@example.org');
    Notification::assertSentOnDemand(EmailChanged::class, fn ($notification, $channels, $recipient) => $recipient->routes['mail'] === $old);
});

test('private photos require the matching shop or a verified unexpired tracking session', function () {
    Storage::disk('local')->put($this->photo, UploadedFile::fake()->image('unit.jpg')->get());
    $url = $this->order->documentUrl($this->photo);
    $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get($this->order->documentUrl('missing.jpg'))->assertNotFound();

    auth()->logout();
    app(TenantContext::class)->clear();
    $publicUrl = $this->order->documentUrl($this->photo, true);
    $this->get($publicUrl)->assertForbidden();
    Livewire::test(PublicTracking::class, ['token' => $this->order->order_number])
        ->set('phoneVerification', '9876')->call('verifyPhone')->assertSet('isVerified', true);
    $this->get($publicUrl)->assertOk();
    $this->get($url)->assertForbidden();
    $this->travel(16)->minutes();
    $this->get($publicUrl)->assertForbidden();
});

test('document migration verifies copies before retiring originals and supports resumption', function () {
    $source = Storage::disk('public');
    $private = Storage::disk('local');
    $source->put($this->photo, 'original');
    $this->artisan('semapon:migrate-order-documents')->assertSuccessful();
    $private->assertMissing($this->photo);
    $this->artisan('semapon:migrate-order-documents --apply')->assertSuccessful();
    $source->assertExists($this->photo);
    expect($private->get($this->photo))->toBe('original');
    $this->artisan('semapon:migrate-order-documents --apply --retire-public')->assertSuccessful();
    $source->assertMissing($this->photo);
    $source->put($this->photo, 'conflict');
    $this->artisan('semapon:migrate-order-documents --apply --retire-public')->assertFailed();
    expect($source->get($this->photo))->toBe('conflict');
    expect($private->get($this->photo))->toBe('original');
});

test('manual reminder scans are limited and become available again', function () {
    $page = Livewire::test(NotificationList::class)->call('scanNow')->call('scanNow');
    $page->call('scanNow')->assertDispatched('toast', fn ($name, $params) => $params[0]['title'] === 'Permintaan dibatasi');
    $this->travel(61)->seconds();
    $page->call('scanNow')->assertDispatched('toast', fn ($name, $params) => $params[0]['title'] !== 'Permintaan dibatasi');
});

test('dashboard responses do not allow browser caching or cross origin embedding', function () {
    $page = $this->get(route('dashboard'))->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    expect($page->headers->get('Cache-Control'))->toContain('no-store');
});

test('an open order stops accepting actions when membership is revoked', function () {
    $component = Livewire::test(OrderDetail::class, ['id' => $this->order->id]);
    $this->membership->delete();
    $component->call('deleteOrder')->assertForbidden();
    $this->assertModelExists($this->order);
});

test('a consumed cash submission cannot create a second ledger entry', function () {
    $component = Livewire::test(FinanceIndex::class)
        ->set('cash_in_amount', 15000)->set('cash_in_desc', 'Modal uji');
    $nonce = $component->snapshot['memo']['dashboardNonce'];
    Cache::put('submitted:'.$nonce.':submitCashIn', true, 60);
    $component->call('submitCashIn')->assertStatus(409);
    $this->assertDatabaseCount('cash_transactions', 0);
});

test('repeated store submissions require a verified dashboard challenge', function () {
    config(['services.turnstile' => ['site_key' => 'site', 'secret' => 'secret', 'hostname' => 'test.example']]);
    Http::fake(['challenges.cloudflare.com/*' => Http::response([
        'success' => true, 'hostname' => 'test.example', 'action' => 'dashboard',
    ])]);
    $form = Livewire::test(CreateStore::class);
    $form->call('createStore')->assertHasErrors('name');
    $form->call('createStore')->assertHasErrors('name');
    $form->call('createStore')->assertDispatched('confirm-dashboard-action');
    Livewire::test(ConfirmAction::class)->call('open')->set('password', 'password')
        ->call('confirm')->assertHasErrors('captcha')
        ->set('password', 'password')->set('captcha', 'verified')->call('confirm')->assertHasNoErrors();
    Http::assertSentCount(1);
    $form->call('createStore')->assertHasErrors('name')->assertNotDispatched('confirm-dashboard-action');
});

test('order csv neutralizes formula prefixes in customer names', function () {
    $this->order->customer->update(['name' => ' =1+1']);
    expect(app(ReportService::class)->exportOrdersCsv($this->shop))->toContain("' =1+1");
});

test('technician address changes require verification and notify the original mailbox', function () {
    session()->put('auth.password_confirmed_at', now()->timestamp);
    $user = User::factory()->create(['status' => 'active', 'phone' => '081234567890']);
    $membership = StoreMembership::create([
        'store_id' => $this->shop->id, 'user_id' => $user->id, 'role' => 'technician', 'status' => 'active',
    ]);
    $tech = TechnicianProfile::create([
        'store_id' => $this->shop->id, 'user_id' => $user->id, 'membership_id' => $membership->id,
        'commission_type' => 'percentage', 'commission_rate' => 25, 'employment_type' => 'commission',
    ]);
    Livewire::test(TechnicianIndex::class)->call('editTechnician', $tech->id)
        ->set('email', 'changed@example.org')->call('updateTechnician')->assertHasNoErrors();
    expect($user->fresh()->status)->toBe('pending_email')
        ->and($user->fresh()->email_verified_at)->toBeNull();
    Notification::assertSentOnDemand(EmailChanged::class, fn ($notification, $channels, $recipient) => $recipient->routes['mail'] === $user->email);

    $other = Store::factory()->create();
    StoreMembership::create(['store_id' => $other->id, 'user_id' => $user->id, 'role' => 'admin', 'status' => 'active']);
    Livewire::test(TechnicianIndex::class)->call('openResetPasswordModal', $tech->id)
        ->set('new_password', 'changed-by-owner')->call('resetPassword')->assertForbidden();
});

test('store admin can view orders but cannot delete without explicit permission', function () {
    $this->membership->update(['role' => 'admin']);
    app(TenantContext::class)->clear();
    $this->get(route('orders.show', $this->order->id))->assertOk();
    Livewire::test(OrderDetail::class, ['id' => $this->order->id])->call('deleteOrder')->assertForbidden();
    $this->assertModelExists($this->order);
});
