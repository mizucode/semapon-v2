<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Services\IndonesianPhone;
use App\Services\MidtransService;
use App\Services\SuperAdminService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;

#[Layout('components.layouts.app')]
class PlatformSettingsManager extends PlatformComponent
{
    public string $platform_name = 'SEMAPON';

    public string $support_email = '';

    public string $support_whatsapp = '';

    public int $default_trial_days = 14;

    public int $grace_period_days = 3;

    public bool $maintenance_mode = false;

    public string $maintenance_message = '';

    public bool $useMidtransDefaults = true;

    /** @var list<string> */
    public array $paymentMethods = [];

    public function mount(): void
    {
        $methods = MidtransService::enabledPayments();
        $this->useMidtransDefaults = $methods === null;
        $this->paymentMethods = $methods ?? [];

        $this->platform_name = (string) PlatformSetting::getValue('platform_name', 'SEMAPON');
        $this->support_email = (string) PlatformSetting::getValue('support_email', 'support@semapon.com');
        $this->support_whatsapp = IndonesianPhone::national(PlatformSetting::getValue('support_whatsapp', ''));
        $this->default_trial_days = (int) PlatformSetting::getValue('default_trial_days', config('semapon.trial_days', 14));
        $this->grace_period_days = (int) PlatformSetting::getValue('grace_period_days', config('semapon.grace_period_days', 3));

        $this->maintenance_mode = (bool) PlatformSetting::getValue('maintenance_mode', false);
        $this->maintenance_message = (string) PlatformSetting::getValue('maintenance_message', 'Platform sedang dalam pemeliharaan terjadwal.');
    }

    public function saveSettings(SuperAdminService $adminService): void
    {
        $validated = $this->validate([
            'useMidtransDefaults' => ['boolean'],
            'paymentMethods' => ['exclude_if:useMidtransDefaults,true', 'required', 'array', 'list', 'min:1'],
            'paymentMethods.*' => ['string', 'distinct', Rule::in(MidtransService::paymentMethodCodes())],
            'platform_name' => ['required', 'string', 'max:80'],
            'support_email' => ['required', 'email', 'max:120'],
            'support_whatsapp' => ['nullable', 'string', new IndonesianPhone],
            'default_trial_days' => ['required', 'integer', 'min:0', 'max:90'],
            'grace_period_days' => ['required', 'integer', 'min:0', 'max:30'],

            'maintenance_mode' => ['boolean'],
            'maintenance_message' => ['nullable', 'string', 'max:500'],
        ], [
            'paymentMethods.required' => 'Pilih minimal satu metode pembayaran.',
            'paymentMethods.*.in' => 'Metode pembayaran tidak tersedia.',
        ]);

        $validated['support_whatsapp'] = IndonesianPhone::canonical($validated['support_whatsapp'] ?? null) ?? '';
        $validated['midtrans_payment_methods'] = $validated['useMidtransDefaults'] ? '' : implode(',', $validated['paymentMethods']);
        unset($validated['useMidtransDefaults'], $validated['paymentMethods']);

        $actorId = Auth::id();
        DB::transaction(function () use ($validated, $actorId, $adminService): void {
            $before = [];
            $after = [];
            foreach ($validated as $key => $value) {
                $previous = PlatformSetting::getValue($key);
                $type = match ($key) {
                    'maintenance_mode' => 'boolean',
                    'default_trial_days', 'grace_period_days' => 'integer',
                    default => 'string',
                };
                if ($previous === $value) {
                    continue;
                }
                $before[$key] = $previous;
                $after[$key] = $value;
                PlatformSetting::setValue($key, $value, $type, $actorId);
                if ($key === 'default_trial_days') {
                    Plan::where('slug', 'pro')->update(['trial_days' => $value]);
                }
            }
            $adminService->logAction(actor: Auth::user(), action: 'platform.settings_updated',
                description: 'Memperbarui konfigurasi Pengaturan Platform', targetType: 'platform_settings',
                beforeState: $before, afterState: $after);
        });

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Pengaturan Disimpan',
            'message' => 'Konfigurasi platform berhasil diperbarui dan dicatat dalam log.',
        ]);
    }

    public function render()
    {
        return view('livewire.super-admin.platform-settings-manager')->layoutData([
            'title' => 'Pengaturan Platform',
            'breadcrumbs' => [
                ['label' => 'Super Admin', 'url' => route('superadmin.dashboard')],
                ['label' => 'Pengaturan Platform'],
            ],
        ]);
    }
}
