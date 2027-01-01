<?php

namespace App\Livewire\SuperAdmin;

use App\Services\PlatformAnalyticsService;
use Livewire\Attributes\Layout;

#[Layout('components.layouts.app')]
class PlatformAnalytics extends PlatformComponent
{
    public function render(PlatformAnalyticsService $analyticsService)
    {
        $analytics = $analyticsService->getAnalytics();

        return view('livewire.super-admin.platform-analytics', [
            'analytics' => $analytics,
        ])->layoutData([
            'title' => 'Analisis Platform',
            'breadcrumbs' => [
                ['label' => 'Super Admin', 'url' => route('superadmin.dashboard')],
                ['label' => 'Analisis Platform'],
            ],
        ]);
    }
}
