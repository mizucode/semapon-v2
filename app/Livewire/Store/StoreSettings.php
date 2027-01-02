<?php

namespace App\Livewire\Store;

use App\Services\IndonesianPhone;
use App\Services\PlanAccess;
use App\Services\TenantContext;
use App\Traits\Livewire\Concerns\ChecksPlanAccess;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app', ['title' => 'Pengaturan Toko', 'breadcrumbs' => [['label' => 'Pengaturan Toko']]])]
class StoreSettings extends Component
{
    use ChecksPlanAccess;
    use WithFileUploads;

    public const DEFAULT_WHATSAPP_TEMPLATE = "Halo *{nama_pelanggan}*, berikut update perbaikan perangkat Anda *{perangkat}* dengan nomor order *{no_order}*.\nStatus saat ini: *{status}*.\n\nPantau progres perbaikan secara live di:\n{link_tracking}\n\nTerima kasih telah mempercayakan servis kepada *{nama_toko}*.";

    public const DEFAULT_WHATSAPP_INVOICE_TEMPLATE = "Halo {nama_pelanggan}, berikut tagihan servis dari *{nama_toko}*:\n\nNo. Order: *{no_order}*\nPerangkat: {perangkat}\n\n*Rincian Biaya:*\n{rincian_biaya}\n\nTotal Biaya: *{total_biaya}*\nSudah Dibayar: {sudah_dibayar}\n*{status_tagihan}*\n\nLihat detail & riwayat servis:\n{link_tracking}\n\nTerima kasih.";

    #[Url(as: 'section')]
    public string $activeSection = 'profile';

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $address = '';

    public string $receipt_header = '';

    public string $receipt_footer = '';

    #[Locked]
    public string $store_code = '';

    public int $default_warranty_days = 30;

    public string $warranty_terms = '';

    public string $intake_terms = '';

    public bool $print_show_customer_info = true;

    public bool $print_show_device_info = true;

    public bool $print_show_physical_condition = true;

    public bool $print_show_intake_terms = true;

    public int $thermal_paper_width = 58;

    public string $receipt_theme_color = '#0f172a';

    public string $whatsapp_template = '';

    public string $whatsapp_invoice_template = '';

    public bool $showLogoModal = false;

    public $logo;

    public ?string $current_logo_path = null;

    public function mount(TenantContext $tenantContext): void
    {
        $store = $tenantContext->getStore();

        if ($store) {
            $this->name = $store->name;
            $this->phone = IndonesianPhone::national($store->phone);
            $this->email = $store->email ?? '';
            $this->address = $store->address ?? '';
            $this->current_logo_path = $store->logo_path;
            $this->store_code = $store->getStoreCode();

            $this->receipt_header = $store->getSetting('receipt_header', $store->name);
            $this->receipt_footer = $store->getSetting('receipt_footer', 'Terima kasih atas kunjungan Anda.');
            $this->default_warranty_days = (int) $store->getSetting('default_warranty_days', 30);
            $this->warranty_terms = (string) $store->getSetting('warranty_terms', "1. Garansi berlaku sejak tanggal pengambilan unit sesuai masa yang tertera pada nota.\n2. Garansi hanya mencakup sparepart dan jenis perbaikan yang sama.\n3. Segel garansi toko wajib dalam keadaan utuh (tidak rusak, robek, atau pernah dibongkar).\n4. Garansi tidak berlaku jika terjadi kelalaian pemakaian (terkena air/cairan, jatuh, pecah, terbakar, atau korsleting).\n5. Wajib membawa nota servis fisik atau menunjukkan bukti tracking resmi saat klaim garansi.");
            $this->intake_terms = (string) $store->getSetting('intake_terms', "1. Tanda terima ini adalah bukti sah penyerahan & kepemilikan saat pengambilan unit.\n2. Pengambilan unit wajib menunjukkan lembar tanda terima ini atau verifikasi pemilik.\n3. Estimasi biaya dan tindakan perbaikan akan dikonfirmasi sebelum pengerjaan dilakukan.");
            $this->print_show_customer_info = (bool) $store->getSetting('print_show_customer_info', true);
            $this->print_show_device_info = (bool) $store->getSetting('print_show_device_info', true);
            $this->print_show_physical_condition = (bool) $store->getSetting('print_show_physical_condition', true);
            $this->print_show_intake_terms = (bool) $store->getSetting('print_show_intake_terms', true);
            $this->thermal_paper_width = (int) $store->getSetting('thermal_paper_width', 58);
            $this->receipt_theme_color = (string) $store->getSetting('receipt_theme_color', '#0f172a');
            $this->whatsapp_template = (string) $store->getSetting('whatsapp_template', self::DEFAULT_WHATSAPP_TEMPLATE);
            $this->whatsapp_invoice_template = (string) $store->getSetting('whatsapp_invoice_template', self::DEFAULT_WHATSAPP_INVOICE_TEMPLATE);
            $features = PlanAccess::forStore($store);
            foreach (['receipt_header' => $store->name, 'receipt_footer' => 'Terima kasih atas kepercayaan Anda.', 'receipt_theme_color' => '#0f172a', 'whatsapp_template' => self::DEFAULT_WHATSAPP_TEMPLATE] as $key => $default) {
                if (! $features[$key]) {
                    $this->{$key} = $default;
                }
            }
            if (! $features['whatsapp_template']) {
                $this->whatsapp_invoice_template = self::DEFAULT_WHATSAPP_INVOICE_TEMPLATE;
            }
        }
    }

    public function updatedLogo(TenantContext $tenantContext): void
    {
        $this->validate([
            'logo' => ['required', 'image', 'max:2048'],
        ]);

        $store = $tenantContext->getStore();
        if (! $store || ! $this->logo) {
            return;
        }

        if ($store->logo_path) {
            Storage::disk('public')->delete($store->logo_path);
        }

        $logoPath = $this->logo->store("stores/{$store->id}", 'public');
        $store->logo_path = $logoPath;
        $store->save();

        $this->current_logo_path = $logoPath;
        $this->logo = null;
        $this->showLogoModal = false;

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Logo Toko Diperbarui',
            'message' => 'Logo toko berhasil diunggah.',
        ]);
    }

    public function saveCroppedLogo(string $dataUrl, TenantContext $tenantContext): void
    {
        $store = $tenantContext->getStore();
        if (! $store) {
            return;
        }

        if (! preg_match('/^data:image\/(png|jpeg|webp);base64,(.+)$/', $dataUrl, $matches)) {
            $this->addError('logo', 'Format gambar logo tidak valid.');

            return;
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || strlen($binary) > 2 * 1024 * 1024) {
            $this->addError('logo', 'Ukuran gambar logo maksimal 2MB.');

            return;
        }

        $imageInfo = @getimagesizefromstring($binary);
        if ($imageInfo === false || $imageInfo[0] <= 0 || $imageInfo[0] !== $imageInfo[1]) {
            $this->addError('logo', 'Logo wajib berukuran rasio 1:1 (persegi).');

            return;
        }

        $ext = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
        $logoPath = "stores/{$store->id}/logo_".Str::ulid().".{$ext}";

        if ($store->logo_path) {
            Storage::disk('public')->delete($store->logo_path);
        }

        Storage::disk('public')->put($logoPath, $binary);

        $store->logo_path = $logoPath;
        $store->save();

        $this->current_logo_path = $logoPath;
        $this->logo = null;
        $this->showLogoModal = false;
        $this->resetErrorBag('logo');

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Logo Toko Diperbarui',
            'message' => 'Logo 1:1 toko berhasil disimpan.',
        ]);
    }

    public function removeLogo(TenantContext $tenantContext): void
    {
        $store = $tenantContext->getStore();
        if (! $store) {
            return;
        }

        if ($store->logo_path) {
            Storage::disk('public')->delete($store->logo_path);
        }

        $store->logo_path = null;
        $store->save();

        $this->current_logo_path = null;
        $this->logo = null;
        $this->showLogoModal = false;

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Logo Toko Dihapus',
            'message' => 'Logo toko berhasil dihapus.',
        ]);
    }

    public function updateStore(TenantContext $tenantContext): void
    {
        $store = $tenantContext->getStore();

        $features = PlanAccess::forStore($store);
        if ($this->activeSection === 'whatsapp' && ! $features['whatsapp_template']) {
            $this->notifyPlanLimit('whatsapp_template');

            return;
        }

        try {
            $validated = $this->validate([
                'name' => ['required', 'string', 'max:255'],
                'phone' => $this->phone === IndonesianPhone::national($store->phone)
                    ? ['exclude']
                    : ['nullable', 'string', new IndonesianPhone],
                'email' => ['nullable', 'email', 'max:255'],
                'address' => ['nullable', 'string', 'max:500'],
                'receipt_header' => $features['receipt_header'] ? ['nullable', 'string', 'max:255'] : ['exclude'],
                'receipt_footer' => $features['receipt_footer'] ? ['nullable', 'string', 'max:500'] : ['exclude'],
                'default_warranty_days' => ['required', 'integer', 'min:0', 'max:365'],
                'warranty_terms' => ['nullable', 'string', 'max:2000'],
                'intake_terms' => ['nullable', 'string', 'max:2000'],
                'print_show_customer_info' => ['boolean'],
                'print_show_device_info' => ['boolean'],
                'print_show_physical_condition' => ['boolean'],
                'print_show_intake_terms' => ['boolean'],
                'thermal_paper_width' => ['required', 'in:58,80'],
                'receipt_theme_color' => $features['receipt_theme_color'] ? ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'] : ['exclude'],
                'whatsapp_template' => $features['whatsapp_template'] ? ['nullable', 'string', 'max:2000'] : ['exclude'],
                'whatsapp_invoice_template' => $features['whatsapp_template'] ? ['nullable', 'string', 'max:2000'] : ['exclude'],
                'logo' => ['nullable', 'image', 'max:2048'], // 2MB Max
            ]);
        } catch (ValidationException $e) {
            $errorKeys = array_keys($e->errors());

            if (array_intersect($errorKeys, ['name', 'phone', 'email', 'address', 'logo'])) {
                $this->activeSection = 'profile';
            } elseif (array_intersect($errorKeys, ['default_warranty_days', 'warranty_terms'])) {
                $this->activeSection = 'warranty';
            } elseif (array_intersect($errorKeys, ['receipt_header', 'receipt_footer', 'intake_terms', 'thermal_paper_width', 'receipt_theme_color'])) {
                $this->activeSection = 'receipt';
            } elseif (array_intersect($errorKeys, ['whatsapp_template', 'whatsapp_invoice_template'])) {
                $this->activeSection = 'whatsapp';
            }

            throw $e;
        }

        if ($this->logo) {
            // Tenant isolated storage directory: stores/{store_id}/logo.ext
            $logoPath = $this->logo->store("stores/{$store->id}", 'public');
            $store->logo_path = $logoPath;
            $this->current_logo_path = $logoPath;
        }

        $store->name = $validated['name'];
        if (array_key_exists('phone', $validated)) {
            $store->phone = $validated['phone'];
        }
        $store->email = $validated['email'];
        $store->address = $validated['address'];

        $settings = [
            'receipt_header' => $validated['receipt_header'] ?? null,
            'receipt_footer' => $validated['receipt_footer'] ?? null,
            'default_warranty_days' => (int) $validated['default_warranty_days'],
            'warranty_terms' => $validated['warranty_terms'] ?? '',
            'intake_terms' => $validated['intake_terms'] ?? '',
            'print_show_customer_info' => (bool) ($validated['print_show_customer_info'] ?? true),
            'print_show_device_info' => (bool) ($validated['print_show_device_info'] ?? true),
            'print_show_physical_condition' => (bool) ($validated['print_show_physical_condition'] ?? true),
            'print_show_intake_terms' => (bool) ($validated['print_show_intake_terms'] ?? true),
            'thermal_paper_width' => (int) $validated['thermal_paper_width'],
            'receipt_theme_color' => ($validated['receipt_theme_color'] ?? null) ?: '#0f172a',
            'whatsapp_template' => trim((string) ($validated['whatsapp_template'] ?? '')) ?: self::DEFAULT_WHATSAPP_TEMPLATE,
            'whatsapp_invoice_template' => trim((string) ($validated['whatsapp_invoice_template'] ?? '')) ?: self::DEFAULT_WHATSAPP_INVOICE_TEMPLATE,
        ];
        foreach (['whatsapp_template', 'receipt_header', 'receipt_footer', 'receipt_theme_color'] as $key) {
            if (! $features[$key]) {
                unset($settings[$key]);
            }
        }
        if (! $features['whatsapp_template']) {
            unset($settings['whatsapp_invoice_template']);
        }
        $store->settings = array_merge($store->settings ?? [], $settings);

        $store->save();

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Pengaturan Disimpan',
            'message' => 'Profil dan preferensi toko Anda berhasil diperbarui.',
        ]);
    }

    public function loadDefaultWarrantyTerms(): void
    {
        $this->warranty_terms = "1. Garansi berlaku sejak tanggal pengambilan unit sesuai masa yang tertera pada nota.\n2. Garansi hanya mencakup sparepart dan jenis perbaikan yang sama.\n3. Segel garansi toko wajib dalam keadaan utuh (tidak rusak, robek, atau pernah dibongkar).\n4. Garansi tidak berlaku jika terjadi kelalaian pemakaian (terkena air/cairan, jatuh, pecah, terbakar, atau korsleting).\n5. Wajib membawa nota servis fisik atau menunjukkan bukti tracking resmi saat klaim garansi.";
    }

    public function loadDefaultIntakeTerms(): void
    {
        $this->intake_terms = "1. Tanda terima ini adalah bukti sah penyerahan & kepemilikan saat pengambilan unit.\n2. Pengambilan unit wajib menunjukkan lembar tanda terima ini atau verifikasi pemilik.\n3. Estimasi biaya dan tindakan perbaikan akan dikonfirmasi sebelum pengerjaan dilakukan.";
    }

    public function loadDefaultWhatsappTemplate(): void
    {
        $this->whatsapp_template = self::DEFAULT_WHATSAPP_TEMPLATE;
    }

    public function loadDefaultWhatsappInvoiceTemplate(): void
    {
        $this->whatsapp_invoice_template = self::DEFAULT_WHATSAPP_INVOICE_TEMPLATE;
    }

    public function render(TenantContext $tenantContext)
    {
        return view('livewire.store.store-settings', [
            'store' => $tenantContext->getStore(),
            'features' => PlanAccess::forStore($tenantContext->getStore()),
        ]);
    }
}
