<?php

namespace App\Livewire\Order;

use App\Models\ServiceOrder;
use App\Models\TechnicianProfile;
use App\Services\QrCodeGenerator;
use App\Services\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.base')]
class PrintReceipt extends Component
{
    public ServiceOrder $order;

    #[Url]
    public string $format = 'thermal'; // 'thermal' (58/80mm), 'a5' (Kertas A5), or 'a4' (Kertas A4)

    #[Url]
    public string $type = 'receipt'; // 'receipt' (Nota Servis), 'intake' (Tanda Terima), or 'invoice' (Invoice Tagihan)

    public function mount(string $id, ?string $format = null, ?string $type = null): void
    {
        if ($type && in_array($type, ['receipt', 'intake', 'invoice'], true)) {
            $this->type = $type;
        } elseif (request()->query('type') && in_array(request()->query('type'), ['receipt', 'intake', 'invoice'], true)) {
            $this->type = request()->query('type');
        }

        $requestedFormat = $format ?? request()->query('format');
        if ($requestedFormat && in_array($requestedFormat, ['thermal', 'standard', 'a4', 'a5'], true)) {
            $this->format = $requestedFormat === 'standard' ? 'a4' : $requestedFormat;
        } elseif ($this->type === 'invoice') {
            $this->format = 'a4';
        }

        $this->order = ServiceOrder::with([
            'store',
            'customer',
            'device',
            'technician',
            'creator',
            'items',
        ])->findOrFail($id);

        if (app(TenantContext::class)->isTechnician()) {
            if ($this->order->technician_id !== auth()->id()) {
                abort(403, 'Order servis ini tidak ditugaskan kepada Anda.');
            }

            $techProfile = TechnicianProfile::where('user_id', auth()->id())->first();
            if (! $techProfile?->canAccessMenu('print_receipt')) {
                abort(403, 'Anda tidak memiliki akses untuk mencetak nota atau tanda terima.');
            }
        }
    }

    public function render()
    {
        $this->order->loadMissing([
            'store',
            'customer',
            'device',
            'technician',
            'creator',
            'items',
        ]);

        $docTitle = match ($this->type) {
            'intake' => "Tanda Terima Servis {$this->order->order_number}",
            'invoice' => "Invoice {$this->order->order_number}",
            default => "Nota Servis {$this->order->order_number}",
        };

        $trackingUrl = route('tracking.show', $this->order->order_number);
        $qrSizeClass = match ($this->format) {
            'thermal' => 'w-20 h-20 print:w-20 print:h-20',
            'a5' => 'w-12 h-12 print:w-12 print:h-12',
            default => 'w-14 h-14 print:w-14 print:h-14',
        };
        $trackingQrSvg = QrCodeGenerator::toSvg($trackingUrl, $qrSizeClass);

        return view('livewire.order.print-receipt', [
            'store' => $this->order->store,
            'trackingQrSvg' => $trackingQrSvg,
        ])->layoutData([
            'title' => $docTitle,
        ]);
    }
}
