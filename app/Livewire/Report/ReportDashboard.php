<?php

namespace App\Livewire\Report;

use App\Services\FinanceService;
use App\Services\ReportService;
use App\Services\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
class ReportDashboard extends Component
{
    public string $activeTab = 'overview'; // 'overview', 'technicians', 'inventory', 'financial'

    public string $startDate = '';

    public string $endDate = '';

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

    public function exportExcel(TenantContext $tenantContext, ReportService $reportService): StreamedResponse
    {
        $store = $tenantContext->getStore();
        $xlsxContent = $reportService->exportFullReportXlsx($store, $this->startDate ?: null, $this->endDate ?: null);
        $fileName = 'laporan_keuangan_'.date('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($xlsxContent) {
            echo $xlsxContent;
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportOrders(TenantContext $tenantContext, ReportService $reportService): StreamedResponse
    {
        $store = $tenantContext->getStore();
        $csvContent = $reportService->exportOrdersCsv($store, $this->startDate ?: null, $this->endDate ?: null);
        $fileName = 'rekap_servis_'.date('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($csvContent) {
            echo $csvContent;
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function render(TenantContext $tenantContext, ReportService $reportService, FinanceService $financeService)
    {
        $store = $tenantContext->getStore();
        $start = $this->startDate ?: null;
        $end = $this->endDate ?: null;

        $serviceStats = $this->activeTab === 'overview'
            ? $reportService->getServiceStats($store, $start, $end)
            : null;
        $serviceTrend = $this->activeTab === 'overview'
            ? $reportService->getDailyServiceTrend($store, $start, $end)
            : null;
        $techStats = $this->activeTab === 'technicians'
            ? $reportService->getTechnicianStats($store, $start, $end)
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
