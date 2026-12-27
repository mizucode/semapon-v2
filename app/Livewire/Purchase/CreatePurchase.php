<?php

namespace App\Livewire\Purchase;

use App\Models\Product;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Exception;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class CreatePurchase extends Component
{
    public ?string $selected_supplier_id = null;

    public float $down_payment = 0;

    public string $purchase_notes = '';

    /**
     * @var array<int, array{product_id: string, quantity: int, unit_cost: float}>
     */
    public array $items = [];

    public function mount(): void
    {
        $this->items = [
            ['product_id' => '', 'quantity' => 1, 'unit_cost' => 0],
        ];
    }

    public function addItemRow(): void
    {
        $this->items[] = ['product_id' => '', 'quantity' => 1, 'unit_cost' => 0];
    }

    public function removeItemRow(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);

        if (empty($this->items)) {
            $this->items[] = ['product_id' => '', 'quantity' => 1, 'unit_cost' => 0];
        }
    }

    public function onProductSelected(int $index): void
    {
        $productId = $this->items[$index]['product_id'] ?? null;
        if ($productId) {
            $product = Product::find($productId);
            if ($product) {
                $this->items[$index]['unit_cost'] = (float) $product->buy_price;
            }
        }
    }

    public function savePurchase(PurchaseService $purchaseService): void
    {
        $this->validate([
            'selected_supplier_id' => ['required', 'exists:suppliers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'down_payment' => ['nullable', 'numeric', 'min:0'],
        ], [], [
            'selected_supplier_id' => 'Supplier',
            'items.*.product_id' => 'Produk',
            'items.*.quantity' => 'Jumlah',
            'items.*.unit_cost' => 'Harga satuan',
            'down_payment' => 'Uang muka',
        ]);

        try {
            $supplier = Supplier::findOrFail($this->selected_supplier_id);
            $purchase = $purchaseService->createPurchase(
                $supplier,
                $this->items,
                (float) $this->down_payment,
                Auth::id(),
                $this->purchase_notes ?: null
            );

            session()->flash('toast', [
                'type' => 'success',
                'title' => 'PO Dibuat',
                'message' => "Order pembelian #{$purchase->purchase_number} berhasil disimpan.",
            ]);

            $this->redirect(route('purchases.index'), navigate: true);
        } catch (Exception $e) {
            $this->dispatch('toast', [
                'type' => 'error',
                'title' => 'Gagal Membuat PO',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function render()
    {
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $products = Product::where('is_active', true)->orderBy('name')->get();

        $totalAmount = collect($this->items)->sum(function (array $row): float {
            $qty = max(0, (int) ($row['quantity'] ?? 0));
            $cost = max(0, (float) ($row['unit_cost'] ?? 0));

            return $qty * $cost;
        });

        $totalQty = collect($this->items)->sum(fn (array $row): int => max(0, (int) ($row['quantity'] ?? 0)));
        $remainingDebt = max(0, $totalAmount - max(0, (float) $this->down_payment));

        return view('livewire.purchase.create-purchase', [
            'suppliers' => $suppliers,
            'products' => $products,
            'totalAmount' => $totalAmount,
            'totalQty' => $totalQty,
            'remainingDebt' => $remainingDebt,
        ])->layoutData([
            'title' => 'Buat Purchase Order (PO)',
            'breadcrumbs' => [
                ['label' => 'Pembelian', 'url' => route('purchases.index')],
                ['label' => 'Buat PO Baru'],
            ],
        ]);
    }
}
