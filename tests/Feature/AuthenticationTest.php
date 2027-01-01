<?php

use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Profile\UserProfile;
use App\Models\User;
use App\Notifications\AccessCode;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
    $response->assertSee('Masuk Akun');
});

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
    $response->assertSee('Daftar Akun Baru');
});

test('users can request a recovery link and reset their password from the authentication panel', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('auth-shell')
        ->assertSee('Kirim Tautan Pemulihan')
        ->assertSee(route('login'));

    Livewire::test(ForgotPassword::class)
        ->set('email', $user->email)
        ->call('sendResetLink')
        ->assertHasNoErrors();

    Notification::assertSentTo($user, ResetPasswordNotification::class);
    $token = Notification::sent($user, ResetPasswordNotification::class)->first()->token;

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertSee('auth-shell')
        ->assertSee('Konfirmasi kata sandi baru')
        ->assertSee(route('password.request'));

    Livewire::withQueryParams(['email' => $user->email])
        ->test(ResetPassword::class, ['token' => $token])
        ->assertSet('email', $user->email)
        ->set('password', 'New-password-123!')
        ->set('password_confirmation', 'New-password-123!')
        ->call('resetPassword')
        ->assertHasNoErrors()
        ->assertRedirect(route('login'));

    expect(Hash::check('New-password-123!', $user->fresh()->password))->toBeTrue();
});

test('new users can register', function () {
    Notification::fake();
    Livewire::test(Register::class)
        ->set('name', 'Budi Santoso')
        ->set('email', 'budi@example.com')
        ->set('phone', '081234567890')
        ->set('password', 'password123')
        ->set('password_confirmation', 'password123')
        ->set('terms', true)
        ->call('register')
        ->assertRedirect(route('login', absolute: false));

    $this->assertGuest();
    $pending = User::where('email', 'budi@example.com')->firstOrFail();
    expect($pending->status)->toBe('pending_email');
    Notification::assertSentTo($pending, AccessCode::class);
    $code = Notification::sent($pending, AccessCode::class)->first()->code;

    Livewire::test(Login::class)->set('code', $code)->call('verifyCode')
        ->assertRedirect(route('dashboard', absolute: false));
    expect($pending->fresh()->email_verified_at)->not->toBeNull();

    $this->assertAuthenticated();

    $user = User::where('email', 'budi@example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->status)->toBe('active');
    expect(strlen($user->id))->toBe(26); // ULID
    expect(Hash::check('password123', $user->password))->toBeTrue();
});

test('users cannot register with invalid data', function () {
    Livewire::test(Register::class)
        ->set('name', '')
        ->set('email', 'not-an-email')
        ->set('phone', '')
        ->set('password', 'short')
        ->set('password_confirmation', 'different')
        ->set('terms', false)
        ->call('register')
        ->assertHasErrors(['name', 'email', 'phone', 'password', 'terms']);

    $this->assertGuest();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create([
        'email' => 'teknisi@semapon.com',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);

    Livewire::test(Login::class)
        ->set('email', 'teknisi@semapon.com')
        ->set('password', 'password123')
        ->call('login')
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('users cannot authenticate with invalid password', function () {
    User::factory()->create([
        'email' => 'teknisi@semapon.com',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);

    Livewire::test(Login::class)
        ->set('email', 'teknisi@semapon.com')
        ->set('password', 'wrong-password')
        ->call('login')
        ->assertHasErrors(['email']);

    $this->assertGuest();
});

test('inactive or suspended users cannot authenticate', function () {
    User::factory()->create([
        'email' => 'banned@semapon.com',
        'password' => Hash::make('password123'),
        'status' => 'suspended',
    ]);

    Livewire::test(Login::class)
        ->set('email', 'banned@semapon.com')
        ->set('password', 'password123')
        ->call('login')
        ->assertHasErrors(['email']);

    $this->assertGuest();
});

test('users are rate limited after 5 failed login attempts', function () {
    User::factory()->create([
        'email' => 'throttle@semapon.com',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);

    $component = Livewire::test(Login::class)
        ->set('email', 'throttle@semapon.com')
        ->set('password', 'wrong-password');

    for ($i = 0; $i < 5; $i++) {
        $component->set('password', 'wrong-password')->call('login');
    }

    $component->set('password', 'password123')->call('login')
        ->assertHasErrors(['email'])->assertSee('Terlalu banyak percobaan');
    $this->assertGuest();
});

test('authenticated users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $response->assertRedirect('/login');
    $this->assertGuest();
});

test('unauthenticated users cannot access protected routes', function () {
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/profile')->assertRedirect('/login');
});

test('users can view and update their profile', function () {
    $user = User::factory()->create([
        'name' => 'Nama Lama',
        'email' => 'lama@example.com',
        'phone' => '0811111111',
    ]);

    Livewire::actingAs($user)
        ->test(UserProfile::class)
        ->assertSet('name', 'Nama Lama')
        ->assertSet('email', 'lama@example.com')
        ->set('name', 'Nama Baru')
        ->set('phone', '0822222222')
        ->call('updateProfile')
        ->assertDispatched('toast');

    $user->refresh();
    expect($user->name)->toBe('Nama Baru');
    expect($user->phone)->toBe('0822222222');
});

test('users can update their password', function () {
    $user = User::factory()->create([
        'password' => Hash::make('old-password-123'),
    ]);

    Livewire::actingAs($user)
        ->test(UserProfile::class)
        ->set('current_password', 'old-password-123')
        ->set('new_password', 'new-password-123')
        ->set('new_password_confirmation', 'new-password-123')
        ->call('updatePassword')
        ->assertDispatched('toast');

    $user->refresh();
    expect(Hash::check('new-password-123', $user->password))->toBeTrue();
});
