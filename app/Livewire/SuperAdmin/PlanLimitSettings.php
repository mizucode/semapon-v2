<?php

namespace App\Livewire\SuperAdmin;

use App\Models\PlatformSetting;
use App\Services\PlanLimitCopy;
use App\Services\SuperAdminService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;
use Throwable;

#[Layout('components.layouts.app')]
class PlanLimitSettings extends PlatformComponent
{
    use WithFileUploads;

    private const IMAGE_RULES = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'];

    public array $copy = [];

    public mixed $image = null;

    #[Locked]
    public ?string $savedImage = null;

    public bool $removeImage = false;

    public function mount(): void
    {
        $this->copy = PlanLimitCopy::current();
        $this->savedImage = $this->copy['image_path'] ?? null;
        unset($this->copy['image_path']);
    }

    public function updatedImage(): void
    {
        try {
            $this->validateOnly('image', ['image' => self::IMAGE_RULES], [
                'image.*' => 'Pilih gambar JPG, PNG, atau WebP dengan ukuran maksimal 2 MB.',
            ]);
        } catch (ValidationException $exception) {
            $this->image = null;
            throw $exception;
        }
        $this->removeImage = false;
    }

    public function clearImage(): void
    {
        $this->image = null;
        $this->removeImage = true;
        $this->resetValidation('image');
    }

    public function cancelImageChange(): void
    {
        $this->reset('image', 'removeImage');
        $this->resetValidation('image');
    }

    public function restoreDefaults(): void
    {
        $this->copy = PlanLimitCopy::defaults();
        $this->resetValidation();
    }

    public function saveSettings(SuperAdminService $adminService): void
    {
        $rules = ['image' => self::IMAGE_RULES];
        $attributes = [];
        foreach (PlanLimitCopy::FIELDS as $key => [$label, $max]) {
            $rules['copy.'.$key] = ['required', 'string', 'max:'.$max];
            $attributes['copy.'.$key] = $label;
        }
        foreach (PlanLimitCopy::labels() as $key => $label) {
            $rules['copy.labels.'.$key] = ['required', 'string', 'max:80'];
            $attributes['copy.labels.'.$key] = $label;
        }

        $data = $this->validate($rules, [
            'image.*' => 'Pilih gambar JPG, PNG, atau WebP dengan ukuran maksimal 2 MB.',
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute maksimal :max karakter.',
        ], $attributes)['copy'];

        $uploaded = $this->image?->store('platform/plan-limit', 'public');
        if ($uploaded === false || ($uploaded && ! Storage::disk('public')->exists($uploaded))) {
            $this->addError('image', 'Gambar gagal disimpan. Silakan coba lagi.');

            return;
        }

        try {
            [$previous, $saved] = DB::transaction(function () use ($data, $adminService, $uploaded): array {
                PlatformSetting::whereKey(PlanLimitCopy::KEY)->lockForUpdate()->first();
                $before = PlanLimitCopy::current();
                $previous = $before['image_path'] ?? null;
                $data['image_path'] = $uploaded ?? ($this->removeImage ? null : $previous);
                PlatformSetting::setValue(PlanLimitCopy::KEY, json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'string', Auth::id());
                $adminService->logAction(
                    actor: Auth::user(),
                    action: 'platform.plan_limit_copy_updated',
                    description: 'Memperbarui redaksi modal batas paket untuk semua toko',
                    targetType: 'platform_settings',
                    beforeState: $before,
                    afterState: $data,
                );

                return [$previous, $data['image_path']];
            });
        } catch (Throwable $exception) {
            if ($uploaded) {
                Storage::disk('public')->delete($uploaded);
            }
            throw $exception;
        }

        if ($previous && $previous !== $saved && str_starts_with($previous, 'platform/plan-limit/')) {
            DB::afterCommit(fn (): bool => Storage::disk('public')->delete($previous));
        }
        $this->savedImage = $saved;
        $this->reset('image', 'removeImage');

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Redaksi disimpan',
            'message' => 'Semua toko akan melihat redaksi baru saat membuka atau memuat ulang halaman.',
        ]);
    }

    public function render(): View
    {
        return view('livewire.super-admin.plan-limit-settings', [
            'imageUrl' => $this->image?->temporaryUrl() ?? ($this->savedImage && ! $this->removeImage ? asset('storage/'.$this->savedImage) : null),
            'fields' => PlanLimitCopy::FIELDS,
            'labels' => PlanLimitCopy::labels(),
        ])->layoutData([
            'title' => 'Redaksi Batas Paket',
            'breadcrumbs' => [
                ['label' => 'Super Admin', 'url' => route('superadmin.dashboard')],
                ['label' => 'Redaksi Batas Paket'],
            ],
        ]);
    }
}
