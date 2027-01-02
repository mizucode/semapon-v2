<?php

use App\Models\Store;
use App\Models\StoreMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects guests to login before showing the guide', function () {
    $this->get(route('guide'))->assertRedirectToRoute('login');
});

it('shows the guide to store members with the appropriate navigation', function (string $role) {
    $user = User::factory()->create();
    $store = Store::factory()->create([
        'owner_id' => $role === 'owner' ? $user->id : User::factory(),
        'status' => 'active',
    ]);
    StoreMembership::create([
        'store_id' => $store->id,
        'user_id' => $user->id,
        'role' => $role,
        'status' => 'active',
        'joined_at' => now(),
    ]);

    $response = $this->actingAs($user)->get(route('guide'))
        ->assertOk()
        ->assertSee(route('guide'))
        ->assertSee('Menerima perangkat dan membuat order')
        ->assertSee('Mencatat DP, cicilan, pelunasan dan koreksi pembayaran');

    if ($role === 'owner') {
        $response->assertSeeInOrder([route('settings.store'), route('subscriptions.index'), route('guide'), route('activity-logs.index')]);
    }

    if ($role === 'technician') {
        $response->assertDontSee(route('support.tickets'));
    } else {
        $response->assertSee(route('support.tickets'));
    }
})->with(['owner', 'admin', 'technician']);
