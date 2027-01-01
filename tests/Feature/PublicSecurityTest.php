<?php

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Models\User;
use App\Notifications\AccessCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();
    Notification::fake();
    $this->registration = [
        'name' => 'Tia',
        'email' => 'tia@example.org',
        'phone' => '+6281234567890',
        'password' => 'example-password',
        'password_confirmation' => 'example-password',
        'terms' => true,
    ];
});

test('public pages apply framing and browser safeguards', function (string $url) {
    $this->get($url)->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Content-Security-Policy')
        ->assertHeader('Permissions-Policy')
        ->assertHeaderMissing('Strict-Transport-Security');
})->with(['/', '/login', '/register', '/lacak']);

test('registration validates the Cloudflare action and hostname before sending a code', function () {
    config(['services.turnstile' => ['site_key' => 'public-key', 'secret' => 'private-key', 'hostname' => 'localhost']]);
    Http::fake(['https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::sequence()
        ->push(['success' => false])
        ->push(['success' => true, 'hostname' => 'other.test', 'action' => 'register'])
        ->push(['success' => true, 'hostname' => 'localhost', 'action' => 'login'])
        ->pushStatus(503)
        ->push(['success' => true, 'hostname' => 'localhost', 'action' => 'register'])]);

    $page = Livewire::test(Register::class)->assertSee('public-key')->assertDontSee('private-key')
        ->set($this->registration)->call('register')->assertHasErrors('captcha');

    foreach (['invalid', 'wrong-host', 'wrong-action', 'outage'] as $token) {
        $page->set('captcha', $token)->call('register')->assertHasErrors('captcha');
        $this->assertDatabaseCount('users', 0);
        Notification::assertNothingSent();
    }

    $page->set('captcha', 'accepted')->call('register')->assertHasNoErrors();
    $this->assertDatabaseHas('users', ['phone' => '081234567890', 'status' => 'pending_email']);
    $this->assertGuest();
    Http::assertSentCount(5);
});

test('login requires a challenge after repeated failures even across accounts', function () {
    config(['services.turnstile' => ['site_key' => 'public-key', 'secret' => 'private-key', 'hostname' => 'localhost']]);
    Http::fake(['*' => Http::response(['success' => true, 'hostname' => 'localhost', 'action' => 'login'])]);
    $user = User::factory()->create();
    $login = Livewire::test(Login::class)->assertDontSee('public-key');

    foreach (range(1, 3) as $i) {
        $login->set('email', "guest{$i}@example.org")->set('password', 'incorrect')
            ->call('login')->assertHasErrors('email');
    }

    $login->assertSee('public-key')->set('email', $user->email)->set('password', 'password')
        ->call('login')->assertHasErrors('captcha');
    $this->assertGuest();
    $login->set('captcha', 'valid')->call('login')->assertHasNoErrors();
    $this->assertAuthenticatedAs($user);
});

test('honeypot and malformed phone numbers do not create accounts', function () {
    Livewire::test(Register::class)->set($this->registration)
        ->set('website', 'filled')->call('register')->assertHasErrors('email')
        ->set('website', '')->set('phone', '12345')->call('register')->assertHasErrors('phone');
    $this->assertDatabaseCount('users', 0);
    Notification::assertNothingSent();
});

test('registration limits apply over both short and daily windows', function () {
    foreach (range(1, 12) as $i) {
        $result = Livewire::test(Register::class)->set($this->registration)
            ->set('email', "user{$i}@example.org")->call('register');
        if (in_array($i, [4, 12], true)) {
            $result->assertHasErrors('email');
        } else {
            $result->assertHasNoErrors();
        }
        if (in_array($i, [4, 7, 10], true)) {
            $this->travel(16)->minutes();
        }
    }
    $this->assertDatabaseCount('users', 10);
});

test('pending account codes expire and can be replaced by signing in again', function () {
    $user = User::factory()->unverified()->create(['status' => 'pending_email']);
    $login = Livewire::test(Login::class)->set('email', $user->email)
        ->set('password', 'password')->call('login')->assertSee('Kode verifikasi');
    $code = Notification::sent($user, AccessCode::class)->first()->code;
    $this->travel(6)->minutes();
    $login->set('code', $code)->call('verifyCode')->assertHasErrors('email');
    $this->assertGuest();
    $login->set('password', 'password')->call('login');
    $newCode = Notification::sent($user, AccessCode::class)->last()->code;
    $login->set('code', $newCode)->call('verifyCode')->assertHasNoErrors();
    $this->assertAuthenticatedAs($user);
});

test('scheduled cleanup retains active and recent accounts', function () {
    $old = User::factory()->unverified()->create(['status' => 'pending_email', 'created_at' => now()->subDays(4)]);
    $active = User::factory()->unverified()->create(['created_at' => now()->subDays(4)]);
    $recent = User::factory()->unverified()->create(['status' => 'pending_email']);

    $this->artisan('semapon:prune-pending-registrations')->assertSuccessful();
    $this->assertModelMissing($old);
    $this->assertModelExists($recent);
    $this->assertModelExists($active);
});

test('login gives a generic error for suspended and unknown users', function () {
    $user = User::factory()->create(['status' => 'suspended']);
    foreach ([$user->email, 'unknown@example.org'] as $email) {
        Livewire::test(Login::class)->set('email', $email)->set('password', 'password')
            ->call('login')->assertSee('Email atau kata sandi yang Anda masukkan salah.')
            ->assertDontSee('suspended');
    }
    $this->assertGuest();
});

test('code challenges lock after five errors and never activate the account', function () {
    $user = User::factory()->unverified()->create(['status' => 'pending_email']);
    $login = Livewire::test(Login::class)->set('email', $user->email)
        ->set('password', 'password')->call('login');
    $code = Notification::sent($user, AccessCode::class)->first()->code;
    foreach (range(1, 5) as $attempt) {
        $login->set('code', '000000')->call('verifyCode')->assertHasErrors('code');
    }
    $login->set('code', $code)->call('verifyCode')->assertHasErrors('email');
    $this->assertGuest();
    expect($user->fresh()->status)->toBe('pending_email');
});

test('partial Turnstile configuration blocks registration without external calls', function () {
    config(['services.turnstile.site_key' => 'public-only']);
    Livewire::test(Register::class)->set($this->registration)->call('register')->assertHasErrors('captcha');
    $this->assertDatabaseCount('users', 0);
    Notification::assertNothingSent();
});

test('repeated registrations cannot overwrite or sign in an existing account', function () {
    $existing = User::factory()->create(['email' => $this->registration['email']]);
    Livewire::test(Register::class)->set($this->registration)->call('register')
        ->assertHasErrors('email');
    $this->assertGuest();
    Notification::assertNothingSent();
    $this->assertDatabaseCount('users', 1);
    expect($existing->fresh()->password)->toBe($existing->password);
});

test('the code form keeps its CSRF token until sign in and cancels outstanding codes', function () {
    $user = User::factory()->unverified()->create(['status' => 'pending_email']);
    $login = Livewire::test(Login::class)->set('email', $user->email)->set('password', 'password');
    $csrf = csrf_token();
    $login->call('login')->assertSee('Kode verifikasi');
    expect(csrf_token())->toBe($csrf);
    $code = Notification::sent($user, AccessCode::class)->first()->code;
    $login->call('cancelCode')->assertDontSee('Kode verifikasi')
        ->set('code', $code)->call('verifyCode')->assertHasErrors('email');
    $this->assertGuest();
});

test('production HTTPS sets HSTS and requires configured Turnstile keys', function () {
    app()->detectEnvironment(fn (): string => 'production');
    $this->get('https://localhost/register')->assertOk()
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    Livewire::test(Register::class)->set($this->registration)->call('register')->assertHasErrors('captcha');
    $this->assertDatabaseCount('users', 0);
});

test('localhost registration accepts the official Cloudflare testing response', function () {
    app()->detectEnvironment(fn (): string => 'local');
    config(['services.turnstile' => [
        'site_key' => '1x00000000000000000000AA',
        'secret' => '1x0000000000000000000000000000000AA',
        'hostname' => 'localhost',
    ]]);

    $endpoint = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    if (getenv('RUN_TURNSTILE_LIVE') === '1') {
        Http::allowStrayRequests([$endpoint]);
    } else {
        Http::fake([$endpoint => Http::response([
            'success' => true,
            'hostname' => 'example.com',
            'metadata' => ['result_with_testing_key' => true],
        ])]);
    }

    Livewire::test(Register::class)->assertSee('1x00000000000000000000AA')
        ->set($this->registration)->set('captcha', 'XXXX.DUMMY.TOKEN.XXXX')->call('register')
        ->assertHasNoErrors()->assertRedirect(route('login', absolute: false));
    $this->assertDatabaseHas('users', ['email' => $this->registration['email'], 'status' => 'pending_email']);
    $this->assertGuest();
});

test('official test keys are rejected outside local development', function () {
    app()->detectEnvironment(fn (): string => 'production');
    config(['services.turnstile' => [
        'site_key' => '1x00000000000000000000AA',
        'secret' => '1x0000000000000000000000000000000AA',
        'hostname' => 'localhost',
    ]]);
    Livewire::test(Register::class)->set($this->registration)
        ->set('captcha', 'XXXX.DUMMY.TOKEN.XXXX')->call('register')->assertHasErrors('captcha');
    $this->assertDatabaseCount('users', 0);
    Notification::assertNothingSent();
});
