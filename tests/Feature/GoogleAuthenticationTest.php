<?php

use App\Livewire\Auth\VerifyEmail;
use App\Livewire\Profile\UserProfile;
use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\User;
use App\Notifications\AccessCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.google' => [
        'client_id' => 'test-client',
        'client_secret' => 'test-secret',
        'redirect' => route('google.callback'),
    ]]);
    Http::preventStrayRequests();
});

function googleCallbackUrl(string $email, bool $verified = true, ?string $domain = null): string
{
    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-token']),
        'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
            'sub' => '123456789',
            'email_verified' => $verified,
            'email' => $email,
            'name' => 'Rina',
            'hd' => $domain,
        ]),
    ]);

    return route('google.callback', ['code' => 'test-code', 'state' => session('google_flow.state')]);
}

test('google login requires configuration', function () {
    config(['services.google.client_secret' => null]);

    $this->get(route('login'))->assertOk()->assertDontSee('Lanjutkan dengan Google');
    $this->get(route('google.redirect'))->assertNotFound();
});

test('google authorization uses a session challenge and refuses a different state', function () {
    $this->get(route('login'))->assertOk()->assertSee('Lanjutkan dengan Google');
    $response = $this->get(route('google.redirect'))->assertRedirect();
    parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
    expect($query['code_challenge_method'])->toBe('S256');
    expect($query['redirect_uri'])->toBe(route('google.callback'));

    $this->get(route('google.callback', ['state' => 'wrong', 'code' => 'bad']))
        ->assertRedirect(route('login'))->assertSessionMissing('google_flow');
    Http::assertNothingSent();
    $this->assertGuest();
});

test('only the linked active user signs in with google', function () {
    $user = User::factory()->create(['google_id' => '123456789']);
    $this->get(route('google.redirect'));
    $callback = googleCallbackUrl($user->email);

    $this->get($callback)->assertRedirect(route('dashboard'))
        ->assertSessionMissing('auth.password_confirmed_at')->assertSessionMissing('google_flow');

    $this->assertAuthenticatedAs($user);
    expect($user->refresh()->last_login_at)->not->toBeNull();
});

test('google refuses inactive accounts and unverified or mismatched email', function (string $status, bool $verified, string $email) {
    User::factory()->create(['email' => 'rina@example.com', 'google_id' => '123456789', 'status' => $status]);
    $this->get(route('google.redirect'));

    $this->get(googleCallbackUrl($email, $verified))->assertRedirect(route('login'))
        ->assertSessionHas('status');

    $this->assertGuest();
})->with([
    'inactive' => ['suspended', true, 'rina@example.com'],
    'unverified' => ['active', false, 'rina@example.com'],
    'mismatch' => ['active', true, 'other@example.com'],
]);

test('matching email alone cannot link an existing account', function () {
    $user = User::factory()->create();
    $this->get(route('google.redirect'));

    $this->get(googleCallbackUrl($user->email))->assertRedirect(route('login'));

    expect($user->refresh()->google_id)->toBeNull();
    $this->assertGuest();
});

test('profile requires the current password before starting a link', function () {
    $this->actingAs(User::factory()->create())->post(route('google.link'), ['password' => 'wrong'])
        ->assertRedirect(route('profile'))->assertSessionMissing('google_flow');
    Http::assertNothingSent();
});

test('profile links only the same verified address', function (string $email, ?string $expectedId) {
    $user = User::factory()->create(['email' => 'rina@example.com']);
    $this->actingAs($user->refresh())->post(route('google.link'), ['password' => 'password'])->assertSessionHas('google_flow');

    $this->get(googleCallbackUrl($email))->assertRedirect(route('profile'))->assertSessionHas('google_status');

    expect($user->refresh()->google_id)->toBe($expectedId);
})->with([
    'same' => ['rina@example.com', '123456789'],
    'different' => ['other@example.com', null],
]);

test('new Google users enter store setup without registration or an email code', function (string $email, ?string $domain) {
    Notification::fake();
    $this->get(route('google.redirect'));

    $this->get(googleCallbackUrl($email, domain: $domain))->assertRedirect(route('stores.create'))
        ->assertSessionMissing('auth.password_confirmed_at');

    $user = User::where('email', $email)->sole();
    $this->assertAuthenticatedAs($user);
    expect($user->google_id)->toBe('123456789');
    expect($user->name)->toBe('Rina');
    expect($user->status)->toBe('active');
    expect($user->email_verified_at)->not->toBeNull();
    expect($user->phone)->toBeNull();
    expect($user->needs_password_setup)->toBeTrue();
    Notification::assertNothingSent();
    $this->get(route('stores.create'))->assertOk();
})->with([
    'gmail' => ['rina@gmail.com', null],
    'workspace' => ['rina@example.com', 'example.com'],
]);

test('unverified Google addresses cannot create an account', function () {
    $this->get(route('google.redirect'));

    $this->get(googleCallbackUrl('rina@gmail.com', false))->assertRedirect(route('login'));

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'rina@gmail.com']);
});

test('google signup respects the registration limit', function () {
    RateLimiter::increment('register-short:127.0.0.1', 900, 3);
    $this->get(route('google.redirect'));

    $this->get(googleCallbackUrl('rina@gmail.com'))->assertRedirect(route('login'))->assertSessionHas('status');

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'rina@gmail.com']);
});

test('third party mailboxes require proof of ownership before activation', function () {
    Notification::fake();
    $this->get(route('google.redirect'));

    $this->get(googleCallbackUrl('rina@example.com'))->assertRedirect(route('verification.notice'));

    $user = User::where('email', 'rina@example.com')->sole();
    expect($user->status)->toBe('pending_email');
    Notification::assertSentTo($user, AccessCode::class);
    $this->assertGuest();
});

test('a recent Google signup can set a password once and later changes require the current password', function () {
    $this->get(route('google.redirect'));
    $this->get(googleCallbackUrl('rina@gmail.com'));
    $user = User::where('email', 'rina@gmail.com')->sole();

    Livewire::test(UserProfile::class)->assertSee('Buat Kata Sandi')
        ->set('new_password', 'Password123!')->set('new_password_confirmation', 'Password123!')
        ->call('updatePassword')->assertHasNoErrors();

    expect($user->refresh()->needs_password_setup)->toBeFalse();
    expect(Hash::check('Password123!', $user->password))->toBeTrue();
    Livewire::test(UserProfile::class)
        ->set('new_password', 'Another123!')->set('new_password_confirmation', 'Another123!')
        ->call('updatePassword')->assertHasErrors('current_password');
});

test('an expired Google sign in cannot set the first password', function () {
    $this->get(route('google.redirect'));
    $this->get(googleCallbackUrl('rina@gmail.com'));
    $this->travel(11)->minutes();

    Livewire::test(UserProfile::class)
        ->set('new_password', 'Password123!')->set('new_password_confirmation', 'Password123!')
        ->call('updatePassword')->assertHasErrors('new_password');

    expect(User::where('email', 'rina@gmail.com')->sole()->needs_password_setup)->toBeTrue();
});

test('super admin still needs the email code after google login', function () {
    Notification::fake();
    $user = User::factory()->create(['google_id' => '123456789']);
    $store = Store::factory()->create(['owner_id' => $user->id, 'is_internal' => true]);
    StoreMembership::create(['user_id' => $user->id, 'store_id' => $store->id, 'role' => 'super_admin', 'status' => 'active']);
    $this->get(route('google.redirect'));

    $this->get(googleCallbackUrl($user->email))->assertRedirect(route('verification.notice'));
    $this->assertGuest();
    Notification::assertSentTo($user, AccessCode::class);

    $code = Notification::sent($user, AccessCode::class)->first()->code;
    Livewire::test(VerifyEmail::class)->set('code', $code)->call('verifyCode')
        ->assertRedirect(route('superadmin.dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
    expect(session('admin_verified_id'))->toBe($user->id);
    expect(session('auth.password_confirmed_at'))->toBeNull();
});
