<?php

use App\Models\Plan;
use App\Models\Store;
use App\Services\SubscriptionService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('orphan audit previews then archives only unreferenced store documents', function () {
    $public = Storage::fake('public');
    $private = Storage::fake('local');
    $this->seed(PlanSeeder::class);
    $store = Store::factory()->create();
    $invoice = app(SubscriptionService::class)->createInvoice($store, Plan::where('slug', 'business')->firstOrFail());
    $proof = 'subscription-proofs/'.$store->id.'/current.jpg';
    $invoice->update(['proof_image' => $proof]);
    $public->put($proof, 'in use');
    $public->put('orders/keep.jpg', 'order');
    $orphans = ['ticket-attachments/tenant/a.pdf', 'subscription-proofs/tenant/b.jpg'];
    foreach ($orphans as $path) {
        $public->put($path, $path);
    }
    $this->artisan('semapon:archive-orphan-documents')->expectsOutput('Dirujuk: 1, tanpa referensi: 2, dipindahkan: 0, gagal: 0.')->assertSuccessful();
    foreach ($orphans as $path) {
        $public->assertExists($path);
        $private->assertMissing('orphan-store-documents/'.$path);
    }
    $this->artisan('semapon:archive-orphan-documents --apply')->expectsOutput('Dirujuk: 1, tanpa referensi: 2, dipindahkan: 2, gagal: 0.')->assertSuccessful();
    foreach ($orphans as $path) {
        $public->assertMissing($path);
        expect($private->get('orphan-store-documents/'.$path))->toBe($path);
    }
    $public->assertExists([$proof, 'orders/keep.jpg']);
    expect($invoice->fresh()->proof_image)->toBe($proof);
    $this->artisan('semapon:archive-orphan-documents --apply')->expectsOutput('Dirujuk: 1, tanpa referensi: 0, dipindahkan: 0, gagal: 0.')->assertSuccessful();
});

test('conflicting archive preserves both files and an identical archive can resume', function () {
    $public = Storage::fake('public');
    $private = Storage::fake('local');
    $path = 'ticket-attachments/tenant/same.txt';
    $archive = 'orphan-store-documents/'.$path;
    $public->put($path, 'original');
    $private->put($archive, 'different');
    $this->artisan('semapon:archive-orphan-documents --apply')->assertFailed();
    expect($public->get($path))->toBe('original')->and($private->get($archive))->toBe('different');
    $private->put($archive, 'original');
    $this->artisan('semapon:archive-orphan-documents --apply')->assertSuccessful();
    $public->assertMissing($path);
    expect($private->get($archive))->toBe('original');
});
