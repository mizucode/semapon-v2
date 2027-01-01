<?php

namespace App\Livewire\Inventory;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductType;
use App\Services\InventoryService;
use App\Services\PlanAccess;
use App\Services\TenantContext;
use App\Traits\Livewire\Concerns\ChecksPlanAccess;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class ProductIndex extends Component
{
    use ChecksPlanAccess;
    use WithPagination;

    public string $search = '';

    public string $typeFilter = '';

    public string $categoryFilter = '';

    public bool $onlyLowStock = false;

    // Modal state
    public bool $showProductModal = false;

    public bool $isEditing = false;

    #[Locked]
    public ?string $editingProductId = null;

    // Form fields
    public string $name = '';

    public ?string $category_id = null;

    public string $sku = '';

    public string $barcode = '';

    public string $type = 'sparepart';

    public $buy_price = 0;

    public $sell_price = 0;

    public int $stock = 0;

    public int $min_stock = 5;

    public string $unit = 'pcs';

    public bool $is_active = true;

    // Quick stock adjustment modal
    public bool $showStockAdjustModal = false;

    public ?Product $selectedProductForStock = null;

    public string $adjust_type = 'in'; // 'in', 'out', 'adjustment'

    public int $adjust_quantity = 1;

    public string $adjust_notes = '';

    /**
     * @var array<string, string>
     */
    public const DEFAULT_TYPE_LABELS = [
        'sparepart' => 'Sparepart',
        'accessory' => 'Aksesoris',
        'unit' => 'Unit HP',
        'other' => 'Lainnya',
    ];

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', Rule::exists('product_categories', 'id')->where('store_id', app(TenantContext::class)->getStoreId())],
            'sku' => ['nullable', 'string', 'max:50'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'type' => ['required', 'string', 'max:100'],
            'buy_price' => ['nullable', 'numeric', 'min:0'],
            'sell_price' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:20'],
            'is_active' => ['boolean'],
        ];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingOnlyLowStock(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(TenantContext $tenantContext): void
    {
        abort_if($tenantContext->isTechnician(), 403);

        $store = $tenantContext->getStore();
        $limit = PlanAccess::reachedCatalogLimit($store, 'products');
        if ($limit !== null) {
            $this->notifyPlanLimit('products', $limit);

            return;
        }

        $this->reset([
            'name', 'category_id', 'sku', 'barcode', 'type',
            'buy_price', 'sell_price', 'stock', 'min_stock', 'unit',
            'is_active', 'editingProductId',
        ]);
        $this->isEditing = false;
        $this->type = 'sparepart';
        $this->unit = 'pcs';
        $this->min_stock = 5;
        $this->is_active = true;
        $this->resetValidation();
        $this->showProductModal = true;
    }

    public function openEditModal(string $productId): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $product = Product::findOrFail($productId);
        $this->editingProductId = $product->id;
        $this->name = $product->name;
        $this->category_id = $product->category_id;
        $this->sku = $product->sku ?? '';
        $this->barcode = $product->barcode ?? '';
        $this->type = $product->type;
        $this->buy_price = (float) $product->buy_price;
        $this->sell_price = (float) $product->sell_price;
        $this->stock = $product->stock;
        $this->min_stock = $product->min_stock;
        $this->unit = $product->unit;
        $this->is_active = $product->is_active;

        $this->isEditing = true;
        $this->resetValidation();
        $this->showProductModal = true;
    }

    public function saveProduct(TenantContext $tenantContext, InventoryService $inventoryService): void
    {
        abort_if($tenantContext->isTechnician(), 403);

        $this->validate();

        $buyPrice = (float) ($this->buy_price ?: 0);
        $sellPrice = (float) ($this->sell_price ?: 0);
        $productType = trim($this->type);

        DB::transaction(function () use ($buyPrice, $sellPrice, $productType, $inventoryService): void {
            $store = $this->lockStore();
            $product = $this->isEditing && $this->editingProductId ? Product::findOrFail($this->editingProductId) : null;
            if ($this->is_active && ! $product?->is_active) {
                $this->checkQuota($store, 'products', PlanAccess::activeCatalogCount($store, 'products') + 1);
            }
            if ($product) {
                $product->update([
                    'name' => $this->name,
                    'category_id' => $this->category_id ?: null,
                    'sku' => $this->sku ?: null,
                    'barcode' => $this->barcode ?: null,
                    'type' => $productType,
                    'buy_price' => $buyPrice,
                    'sell_price' => $sellPrice,
                    'min_stock' => $this->min_stock,
                    'unit' => $this->unit,
                    'is_active' => $this->is_active,
                ]);

                $this->dispatch('toast', [
                    'type' => 'success',
                    'title' => 'Produk Diperbarui',
                    'message' => "Data barang '{$this->name}' berhasil disimpan.",
                ]);
            } else {
                $product = Product::create([
                    'store_id' => $store->id,
                    'name' => $this->name,
                    'category_id' => $this->category_id ?: null,
                    'sku' => $this->sku ?: null,
                    'barcode' => $this->barcode ?: null,
                    'type' => $productType,
                    'buy_price' => $buyPrice,
                    'sell_price' => $sellPrice,
                    'stock' => 0,
                    'min_stock' => $this->min_stock,
                    'unit' => $this->unit,
                    'is_active' => $this->is_active,
                ]);

                // If initial stock was provided, record initial stock-in movement
                if ($this->stock > 0) {
                    $inventoryService->recordStockIn(
                        $product,
                        $this->stock,
                        $buyPrice,
                        Auth::id(),
                        'Stok awal saat pendaftaran produk'
                    );
                }

                $this->dispatch('toast', [
                    'type' => 'success',
                    'title' => 'Barang Ditambahkan',
                    'message' => "Barang '{$this->name}' berhasil ditambahkan ke inventaris.",
                ]);
            }

        });
        $this->showProductModal = false;
    }

    public function openStockAdjustModal(string $productId): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $this->selectedProductForStock = Product::findOrFail($productId);
        $this->adjust_type = 'in';
        $this->adjust_quantity = 1;
        $this->adjust_notes = '';
        $this->resetValidation();
        $this->showStockAdjustModal = true;
    }

    public function submitStockAdjustment(InventoryService $inventoryService): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $this->validate([
            'adjust_quantity' => ['required', 'integer', 'min:1'],
            'adjust_type' => ['required', 'in:in,out,adjustment'],
        ]);

        if (! $this->selectedProductForStock) {
            return;
        }

        try {
            if ($this->adjust_type === 'in') {
                $inventoryService->recordStockIn(
                    $this->selectedProductForStock,
                    $this->adjust_quantity,
                    (float) $this->selectedProductForStock->buy_price,
                    Auth::id(),
                    $this->adjust_notes ?: 'Penerimaan stok manual'
                );
            } elseif ($this->adjust_type === 'out') {
                $inventoryService->recordStockOut(
                    $this->selectedProductForStock,
                    $this->adjust_quantity,
                    Auth::id(),
                    $this->adjust_notes ?: 'Pengeluaran stok manual'
                );
            } elseif ($this->adjust_type === 'adjustment') {
                $inventoryService->adjustStock(
                    $this->selectedProductForStock,
                    $this->adjust_quantity,
                    Auth::id(),
                    $this->adjust_notes ?: 'Penyesuaian stok opname'
                );
            }

            $this->showStockAdjustModal = false;
            $this->dispatch('toast', [
                'type' => 'success',
                'title' => 'Stok Berhasil Diperbarui',
                'message' => "Perubahan stok untuk '{$this->selectedProductForStock->name}' berhasil dicatat.",
            ]);
        } catch (\Exception $e) {
            $this->addError('adjust_quantity', $e->getMessage());
        }
    }

    public function render(TenantContext $tenantContext)
    {
        $isTechnician = $tenantContext->isTechnician();
        $query = Product::with('category');

        if (! empty($this->search)) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('sku', 'like', "%{$this->search}%")
                    ->orWhere('barcode', 'like', "%{$this->search}%");
            });
        }

        if (! empty($this->typeFilter)) {
            $query->where('type', $this->typeFilter);
        }

        if (! empty($this->categoryFilter)) {
            $query->where('category_id', $this->categoryFilter);
        }

        if ($this->onlyLowStock) {
            $query->lowStock();
        }

        $store = $tenantContext->getStore();
        if ($store) {
            ProductType::ensureDefaultsForStore($store->id);
        }

        $products = $query->latest()->paginate(15);
        $categories = ProductCategory::withCount('products')->orderBy('name')->get();
        $productTypes = ProductType::orderBy('name')->get();

        $availableTypes = $productTypes->pluck('name', 'slug')->all();
        $storeTypes = Product::query()
            ->select('type')
            ->whereNotNull('type')
            ->where('type', '!=', '')
            ->distinct()
            ->orderBy('type')
            ->pluck('type');

        foreach ($storeTypes as $storeType) {
            if (! array_key_exists($storeType, $availableTypes)) {
                $availableTypes[$storeType] = self::DEFAULT_TYPE_LABELS[$storeType] ?? $storeType;
            }
        }

        // Stats
        $stats = [
            'total_items' => Product::count(),
            'low_stock_count' => Product::lowStock()->count(),
            'spareparts_count' => Product::where('type', 'sparepart')->count(),
            'accessories_count' => Product::where('type', 'accessory')->count(),
        ];

        $reachedLimit = $isTechnician ? null : PlanAccess::reachedCatalogLimit($store, 'products');
        $activationBlocked = $reachedLimit !== null && $this->showProductModal && $this->isEditing && $this->editingProductId
            && Product::whereKey($this->editingProductId)->where('is_active', false)->exists();

        return view('livewire.inventory.product-index', [
            'isTechnician' => $isTechnician,
            'canAdd' => ! $isTechnician && $reachedLimit === null,
            'reachedLimit' => $reachedLimit,
            'activationLimit' => $activationBlocked ? $reachedLimit : null,
            'products' => $products,
            'categories' => $categories,
            'availableTypes' => $availableTypes,
            'stats' => $stats,
        ])->layoutData([
            'title' => 'Manajemen Inventaris & Sparepart',
            'breadcrumbs' => [
                ['label' => 'Inventaris & Sparepart'],
            ],
        ]);
    }
}
