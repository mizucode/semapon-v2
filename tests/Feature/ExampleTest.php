<?php

use App\Models\Plan;
use App\Models\PlatformSetting;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('visitors can compare active plan prices, limits and features', function () {
    $this->seed(PlanSeeder::class);
    Plan::where('slug', 'business')->update(['is_active' => false, 'name' => 'Paket tersembunyi']);
    Plan::where('slug', 'pro')->update(['price_monthly' => 65000]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['Perbandingan harga dan fitur paket Semapon', 'Free', 'Pro', 'Rekomendasi', 'Rp0', 'Rp65.000'])
        ->assertSeeInOrder(['Batas penggunaan', 'Order per bulan', 'Tanpa batas', 'Teknisi aktif', 'Foto per order'])
        ->assertSeeInOrder(['Template WhatsApp kustom', 'Tidak tersedia', 'Tersedia'])
        ->assertDontSee('Paket tersembunyi');
});

test('the application returns a successful response', function () {
    $response = $this->get('/');

    $response->assertStatus(200)
        ->assertSee('Dari meja penerimaan sampai kasir')
        ->assertDontSee('Masalah dan solusi')
        ->assertSeeInOrder(['Apa kendala Anda di toko servis?', 'Pemilik Toko', 'Admin', 'Teknisi', 'Kasir', 'Pelanggan'])
        ->assertSee('Solusi Semapon')
        ->assertSee('Antrean & Riwayat Order Servis')
        ->assertSee('Data contoh')
        ->assertSee('Raka Putra')
        ->assertDontSee('Kelola Servis')
        ->assertDontSee('wa.me/')
        ->assertSee('href="#fitur"', false)
        ->assertSeeInOrder(['Mulai Gratis', route('tracking.lookup'), 'Cek Status Servis', 'Antrean & Riwayat Order Servis'])
        ->assertDontSee('Lihat Fitur')
        ->assertDontSee('id="tracking-code"', false);
});

test('visitors can explore features without signing in', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('id="fitur"', false)
        ->assertSee('Mudah digunakan')
        ->assertSee('Dari meja penerimaan sampai kasir')
        ->assertSee(route('register'));
});

test('customers can open the separate repair lookup without signing in', function () {
    $this->get(route('tracking.lookup'))
        ->assertOk()
        ->assertSeeText('Lacak status servis')
        ->assertSee('id="tracking-code"', false)
        ->assertSee('href="'.route('home').'#fitur"', false)
        ->assertSee('href="'.route('home').'#faq"', false)
        ->assertSee('Tidak menemukan nomor order?');
});

test('visitors can reach help from login and email the current support address', function () {
    $this->get(route('login'))->assertOk()->assertSee('href="'.route('help').'"', false);
    $this->get(route('help'))->assertOk()->assertSee('href="mailto:support@semapon.com"', false);

    PlatformSetting::setValue('support_email', 'help@example.com');

    $this->get(route('help'))->assertOk()
        ->assertSeeText('help@example.com')
        ->assertSee('href="mailto:help@example.com"', false)
        ->assertDontSee('support@semapon.com');
});
