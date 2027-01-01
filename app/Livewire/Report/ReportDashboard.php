<?php

namespace App\Livewire\Report;

use App\Services\FinanceService;
use App\Services\PlanAccess;
use App\Services\ReportService;
use App\Services\TenantContext;
use App\Traits\Livewire\Concerns\ChecksPlanAccess;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
class ReportDashboard extends Component
{
    use ChecksPlanAccess;

    public string $activeTab = 'overview'; // 'overview', 'technicians', 'inventory', 'financial'

    public string $startDate = '';

    public string $endDate = '';

    public string $technicianStatus = 'all'; // 'all', 'active', 'inactive'

    public string $orderStatus = '';

    public function mount(): void
    {
        $this->startDate = now()->startOfMonth()->toDateString();
        $this->endDate = now()->toDateString();

        if (request()->routeIs('reports.technicians')) {
            $this->activeTab = 'technicians';
        } elseif (request()->routeIs('reports.inventory')) {
            $this->activeTab = 'inventory';
        } elseif (request()->routeIs('reports.financial')) {
            $this->activeTab = 'financial';
        } else {
            $this->activeTab = 'overview';
        }
    }

    private function exportFilePrefix(): string
    {
        return match ($this->activeTab) {
            'financial' => 'laporan_arus_kas',
            'technicians' => 'laporan_kinerja_teknisi',
            'inventory' => 'laporan_valuasi_inventaris',
            default => 'laporan_ringkasan_servis',
        };
    }

    public function exportExcel(TenantContext $tenantContext, ReportService $reportService): ?StreamedResponse
    {
        $store = $tenantContext->getStore();
        if (! $this->applyReportRange($store)) {
            return null;
        }
        $xlsxContent = PlanAccess::excel($store, false, fn (): string => $reportService->exportTabXlsx(
            $store,
            $this->activeTab,
            $this->startDate ?: null,
            $this->endDate ?: null,
            $this->orderStatus ?: null,
            $this->technicianStatus
        ));
        if ($xlsxContent === null) {
            $this->notifyPlanLimit('excel', PlanAccess::forStore($store)['excel']);

            return null;
        }
        $fileName = $this->exportFilePrefix().'_'.date('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($xlsxContent) {
            echo $xlsxContent;
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportOrders(TenantContext $tenantContext, ReportService $reportService): ?StreamedResponse
    {
        $store = $tenantContext->getStore();
        if (! $this->applyReportRange($store)) {
            return null;
        }
        $this->requirePlanAccess(PlanAccess::forStore($store)['csv'], 'csv');
        $fileName = $this->exportFilePrefix().'_'.date('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($store, $reportService): void {
            $reportService->exportTabCsv(
                $store,
                $this->activeTab,
                $this->startDate ?: null,
                $this->endDate ?: null,
                $this->orderStatus ?: null,
                $this->technicianStatus,
                stream: true,
            );
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function render(TenantContext $tenantContext, ReportService $reportService, FinanceService $financeService)
    {
        $store = $tenantContext->getStore();
        $this->applyReportRange($store);
        $start = $this->startDate ?: null;
        $end = $this->endDate ?: null;

        if ($start && $end && $start > $end) {
            [$start, $end] = [$end, $start];
        }

        $orderStatus = $this->orderStatus ?: null;

        $serviceStats = $this->activeTab === 'overview'
            ? $reportService->getServiceStats($store, $start, $end, $orderStatus)
            : null;
        $serviceTrend = $this->activeTab === 'overview'
            ? $reportService->getDailyServiceTrend($store, $start, $end, $orderStatus)
            : null;
        $techStats = $this->activeTab === 'technicians'
            ? $reportService->getTechnicianStats($store, $start, $end, $this->technicianStatus)
            : [];
        $inventoryStats = $this->activeTab === 'inventory'
            ? $reportService->getInventoryStats($store)
            : null;
        $financialSummary = $this->activeTab === 'financial'
            ? $financeService->getFinancialSummary($store, $start, $end)
            : null;
        $cashFlowTrend = $this->activeTab === 'financial'
            ? $reportService->getDailyCashFlowTrend($store, $start, $end)
            : null;
        $expenseBreakdown = $this->activeTab === 'financial'
            ? $reportService->getExpenseCategoryBreakdown($store, $start, $end)
            : [];

        $pageTitle = match ($this->activeTab) {
            'technicians' => 'Kinerja Teknisi',
            'inventory' => 'Valuasi Inventaris',
            'financial' => 'Arus Kas',
            default => 'Ringkasan Servis',
        };

        return view('livewire.report.report-dashboard', [
            'pageTitle' => $pageTitle,
            'serviceStats' => $serviceStats,
            'serviceTrend' => $serviceTrend,
            'techStats' => $techStats,
            'inventoryStats' => $inventoryStats,
            'financialSummary' => $financialSummary,
            'cashFlowTrend' => $cashFlowTrend,
            'expenseBreakdown' => $expenseBreakdown,
        ])->layoutData([
            'title' => "Laporan {$pageTitle}",
            'breadcrumbs' => [
                ['label' => 'Laporan'],
                ['label' => $pageTitle],
            ],
        ]);
    }
}
