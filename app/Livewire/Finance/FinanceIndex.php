<?php

namespace App\Livewire\Finance;

use App\Models\CashTransaction;
use App\Models\ExpenseCategory;
use App\Services\FinanceService;
use App\Services\PlanAccess;
use App\Services\ReportService;
use App\Services\TenantContext;
use App\Traits\Livewire\Concerns\ChecksPlanAccess;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
class FinanceIndex extends Component
{
    use ChecksPlanAccess;
    use WithPagination;

    public string $mode = 'summary'; // 'summary', 'income', 'expenses'

    public string $typeFilter = '';

    public string $startDate = '';

    public string $endDate = '';

    // Modal: Record Expense
    public bool $showExpenseModal = false;

    public float $expense_amount = 0;

    public ?string $expense_category_id = null;

    public string $expense_method = 'cash';

    public string $expense_notes = '';

    // Modal: Manual Cash-in
    public bool $showCashInModal = false;

    public float $cash_in_amount = 0;

    public string $cash_in_category = 'modal_awal';

    public string $cash_in_desc = '';

    public function mount(): void
    {
        $this->startDate = now()->startOfMonth()->toDateString();
        $this->endDate = now()->toDateString();

        if (request()->routeIs('finances.income')) {
            $this->mode = 'income';
            $this->typeFilter = 'in';
        } elseif (request()->routeIs('finances.expenses')) {
            $this->mode = 'expenses';
            $this->typeFilter = 'out';
        }
    }

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStartDate(): void
    {
        $this->resetPage();
    }

    public function updatingEndDate(): void
    {
        $this->resetPage();
    }

    public function openExpenseModal(): void
    {
        $this->reset(['expense_amount', 'expense_category_id', 'expense_notes']);
        $this->expense_method = 'cash';
        $this->resetValidation();
        $this->showExpenseModal = true;
    }

    public function submitExpense(TenantContext $tenantContext, FinanceService $financeService): void
    {
        $this->validate([
            'expense_amount' => ['required', 'numeric', 'min:1', 'decimal:0,2', 'max:999999999999'],
            'expense_category_id' => ['nullable', Rule::exists('expense_categories', 'id')->where('store_id', app(TenantContext::class)->getStoreId())],
            'expense_method' => ['required', 'in:cash,transfer'],
            'expense_notes' => ['required', 'string', 'max:255'],
        ]);

        try {
            $store = $tenantContext->getStore();
            $financeService->recordExpense(
                $store,
                $this->expense_amount,
                $this->expense_category_id ?: null,
                $this->expense_method,
                Auth::id(),
                $this->expense_notes
            );

            $this->showExpenseModal = false;
            $this->dispatch('toast', [
                'type' => 'success',
                'title' => 'Pengeluaran Dicatat',
                'message' => 'Biaya operasional berhasil dibukukan ke kas toko.',
            ]);
        } catch (Exception $e) {
            $this->addError('expense_amount', $e->getMessage());
        }
    }

    public function openCashInModal(): void
    {
        $this->reset(['cash_in_amount', 'cash_in_desc']);
        $this->cash_in_category = 'modal_awal';
        $this->resetValidation();
        $this->showCashInModal = true;
    }

    public function submitCashIn(TenantContext $tenantContext): void
    {
        $this->validate([
            'cash_in_amount' => ['required', 'numeric', 'min:1', 'decimal:0,2', 'max:999999999999'],
            'cash_in_category' => ['required', 'in:modal_awal,pendapatan_lain'],
            'cash_in_desc' => ['required', 'string', 'max:255'],
        ]);

        $store = $tenantContext->getStore();

        CashTransaction::create([
            'store_id' => $store->id,
            'user_id' => Auth::id(),
            'type' => 'in',
            'amount' => $this->cash_in_amount,
            'category' => $this->cash_in_category,
            'description' => $this->cash_in_desc,
        ]);

        $this->showCashInModal = false;
        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Pemasukan Kas Dicatat',
            'message' => 'Saldo kas berhasil ditambahkan.',
        ]);
    }

    public function exportExcel(TenantContext $tenantContext, ReportService $reportService): ?StreamedResponse
    {
        $store = $tenantContext->getStore();
        if (! $this->applyReportRange($store)) {
            return null;
        }
        $xlsxContent = PlanAccess::excel($store, true, fn (): string => $reportService->exportFullReportXlsx($store, $this->startDate ?: null, $this->endDate ?: null));
        if ($xlsxContent === null) {
            $features = PlanAccess::forStore($store);
            if ($features['full_excel']) {
                $this->notifyPlanLimit('excel', $features['excel']);
            } else {
                $this->notifyPlanLimit('full_excel');
            }

            return null;
        }
        $fileName = 'laporan_keuangan_'.date('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($xlsxContent) {
            echo $xlsxContent;
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function render(TenantContext $tenantContext, FinanceService $financeService)
    {
        $store = $tenantContext->getStore();
        $this->applyReportRange($store);
        $summary = $this->mode === 'summary'
            ? $financeService->getFinancialSummary(
                $store,
                $this->startDate ?: null,
                $this->endDate ?: null
            )
            : null;

        $query = CashTransaction::with('user');

        $effectiveType = match ($this->mode) {
            'income' => 'in',
            'expenses' => 'out',
            default => $this->typeFilter,
        };

        if (! empty($effectiveType)) {
            $query->where('type', $effectiveType);
        }

        if (! empty($this->startDate)) {
            $query->where('created_at', '>=', Carbon::parse($this->startDate)->startOfDay());
        }

        if (! empty($this->endDate)) {
            $query->where('created_at', '<=', Carbon::parse($this->endDate)->endOfDay());
        }

        $transactions = (clone $query)->latest()->paginate(20);
        $expenseCategories = ExpenseCategory::orderBy('name')->get();

        $chart = null;
        $summaryChart = null;
        if ($this->mode === 'summary') {
            $summaryChartQuery = CashTransaction::query();
            if (! empty($this->startDate)) {
                $summaryChartQuery->where('created_at', '>=', Carbon::parse($this->startDate)->startOfDay());
            }
            if (! empty($this->endDate)) {
                $summaryChartQuery->where('created_at', '<=', Carbon::parse($this->endDate)->endOfDay());
            }
            $summaryChart = $this->buildSummaryChartData($summaryChartQuery);
        } elseif ($this->mode === 'income' || $this->mode === 'expenses') {
            $chart = $this->buildDailyChartData(clone $query);
        }

        $pageTitle = match ($this->mode) {
            'income' => 'Pemasukan Kas',
            'expenses' => 'Pengeluaran Kas',
            default => 'Ringkasan Kas',
        };

        return view('livewire.finance.finance-index', [
            'pageTitle' => $pageTitle,
            'summary' => $summary,
            'transactions' => $transactions,
            'expenseCategories' => $expenseCategories,
            'chart' => $chart,
            'summaryChart' => $summaryChart,
        ])->layoutData([
            'title' => $pageTitle,
            'breadcrumbs' => [
                ['label' => 'Keuangan'],
                ['label' => $pageTitle],
            ],
        ]);
    }

    /**
     * Build daily dual-series (income vs expense) chart data for Ringkasan Kas.
     *
     * @return array{points: list<array{date: string, label: string, full_date: string, income: float, expense: float, income_percent: float, expense_percent: float, count: int}>, max: float, total_income: float, total_expense: float}
     */
    protected function buildSummaryChartData($baseQuery): array
    {
        $dailyRows = $baseQuery
            ->selectRaw("
                DATE(created_at) as tx_date,
                COALESCE(SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END), 0) as income_amount,
                COALESCE(SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END), 0) as expense_amount,
                COUNT(*) as tx_count
            ")
            ->groupBy('tx_date')
            ->orderBy('tx_date')
            ->get()
            ->keyBy('tx_date');

        $start = ! empty($this->startDate) ? Carbon::parse($this->startDate)->startOfDay() : now()->startOfMonth();
        $end = ! empty($this->endDate) ? Carbon::parse($this->endDate)->startOfDay() : now()->startOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        $points = [];
        $daySpan = $start->diffInDays($end) + 1;

        if ($daySpan <= 45) {
            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                $key = $cursor->toDateString();
                $row = $dailyRows->get($key);
                $points[] = [
                    'date' => $key,
                    'label' => $cursor->format('d/m'),
                    'full_date' => $cursor->translatedFormat('d M Y'),
                    'income' => (float) ($row->income_amount ?? 0),
                    'expense' => (float) ($row->expense_amount ?? 0),
                    'income_percent' => 0.0,
                    'expense_percent' => 0.0,
                    'count' => (int) ($row->tx_count ?? 0),
                ];
                $cursor->addDay();
            }
        } else {
            foreach ($dailyRows as $dateKey => $row) {
                $date = Carbon::parse($dateKey);
                $points[] = [
                    'date' => $dateKey,
                    'label' => $date->format('d/m'),
                    'full_date' => $date->translatedFormat('d M Y'),
                    'income' => (float) $row->income_amount,
                    'expense' => (float) $row->expense_amount,
                    'income_percent' => 0.0,
                    'expense_percent' => 0.0,
                    'count' => (int) $row->tx_count,
                ];
            }
        }

        $totalIncome = array_sum(array_column($points, 'income'));
        $totalExpense = array_sum(array_column($points, 'expense'));
        $max = 0.0;
        foreach ($points as $p) {
            $max = max($max, $p['income'], $p['expense']);
        }

        foreach ($points as &$point) {
            $point['income_percent'] = $max > 0 ? round(($point['income'] / $max) * 100, 1) : 0.0;
            $point['expense_percent'] = $max > 0 ? round(($point['expense'] / $max) * 100, 1) : 0.0;
        }
        unset($point);

        return [
            'points' => $points,
            'max' => (float) $max,
            'total_income' => (float) $totalIncome,
            'total_expense' => (float) $totalExpense,
        ];
    }

    /**
     * Build daily trend chart data for income/expense pages.
     *
     * @return array{points: list<array{date: string, label: string, full_date: string, amount: float, count: int, percent: float}>, max: float, total: float, average: float}
     */
    protected function buildDailyChartData($baseQuery): array
    {
        $dailyRows = $baseQuery
            ->selectRaw('DATE(created_at) as tx_date, SUM(amount) as total_amount, COUNT(*) as tx_count')
            ->groupBy('tx_date')
            ->orderBy('tx_date')
            ->get()
            ->keyBy('tx_date');

        $start = ! empty($this->startDate) ? Carbon::parse($this->startDate)->startOfDay() : now()->startOfMonth();
        $end = ! empty($this->endDate) ? Carbon::parse($this->endDate)->startOfDay() : now()->startOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        $points = [];
        $daySpan = $start->diffInDays($end) + 1;

        if ($daySpan <= 45) {
            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                $key = $cursor->toDateString();
                $row = $dailyRows->get($key);
                $points[] = [
                    'date' => $key,
                    'label' => $cursor->format('d/m'),
                    'full_date' => $cursor->translatedFormat('d M Y'),
                    'amount' => (float) ($row->total_amount ?? 0),
                    'count' => (int) ($row->tx_count ?? 0),
                    'percent' => 0.0,
                ];
                $cursor->addDay();
            }
        } else {
            foreach ($dailyRows as $dateKey => $row) {
                $date = Carbon::parse($dateKey);
                $points[] = [
                    'date' => $dateKey,
                    'label' => $date->format('d/m'),
                    'full_date' => $date->translatedFormat('d M Y'),
                    'amount' => (float) $row->total_amount,
                    'count' => (int) $row->tx_count,
                    'percent' => 0.0,
                ];
            }
        }

        $total = array_sum(array_column($points, 'amount'));
        $max = ! empty($points) ? max(array_column($points, 'amount')) : 0.0;

        foreach ($points as &$point) {
            $point['percent'] = $max > 0 ? round(($point['amount'] / $max) * 100, 1) : 0.0;
        }
        unset($point);

        $average = count($points) > 0 ? ($total / count($points)) : 0.0;

        return [
            'points' => $points,
            'max' => (float) $max,
            'total' => (float) $total,
            'average' => (float) $average,
        ];
    }
}
