<?php

use App\Livewire\Profile\UserProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function makeSquarePngDataUrl(int $width = 100, int $height = 100): string
{
    $image = imagecreatetruecolor($width, $height);
    ob_start();
    imagepng($image);
    $binary = ob_get_clean();
    imagedestroy($image);

    return 'data:image/png;base64,'.base64_encode($binary);
}

it('saves and replaces a cropped 1:1 profile avatar', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $this->actingAs($user);

    $firstDataUrl = makeSquarePngDataUrl(100, 100);

    Livewire::test(UserProfile::class)
        ->set('showAvatarModal', true)
        ->call('saveCroppedAvatar', $firstDataUrl)
        ->assertHasNoErrors()
        ->assertSet('showAvatarModal', false);

    $user->refresh();
    expect($user->avatar_path)->not->toBeNull();
    Storage::disk('public')->assertExists($user->avatar_path);

    $oldPath = $user->avatar_path;
    $secondDataUrl = makeSquarePngDataUrl(120, 120);

    Livewire::test(UserProfile::class)
        ->call('saveCroppedAvatar', $secondDataUrl)
        ->assertHasNoErrors();

    $user->refresh();
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($user->avatar_path);
});

it('rejects non-square or invalid cropped avatar data', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(UserProfile::class)
        ->call('saveCroppedAvatar', makeSquarePngDataUrl(120, 80))
        ->assertHasErrors(['avatar']);

    Livewire::test(UserProfile::class)
        ->call('saveCroppedAvatar', 'invalid-data-url')
        ->assertHasErrors(['avatar']);

    expect($user->fresh()->avatar_path)->toBeNull();
});

it('removes an existing profile avatar', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $this->actingAs($user);

    $path = UploadedFile::fake()->image('avatar.jpg')->store("avatars/{$user->id}", 'public');
    $user->update(['avatar_path' => $path]);

    Livewire::test(UserProfile::class)
        ->set('showAvatarModal', true)
        ->call('removeAvatar')
        ->assertHasNoErrors()
        ->assertSet('showAvatarModal', false);

    expect($user->fresh()->avatar_path)->toBeNull();
    Storage::disk('public')->assertMissing($path);
});
