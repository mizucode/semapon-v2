<?php

namespace App\Http\Middleware;

use App\Models\TechnicianProfile;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function __construct(
        protected TenantContext $tenantContext
    ) {}

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (in_array('super_admin', $roles, true)) {
            if ($request->user() && $request->user()->isSuperAdmin()) {
                return $next($request);
            }

            if ($roles === ['super_admin']) {
                abort(403, 'Anda tidak memiliki hak akses untuk membuka halaman ini.');
            }
        }

        $currentRole = $this->tenantContext->getRole();

        if ($currentRole === 'technician') {
            $storeId = $this->tenantContext->getStoreId();
            $techProfile = $storeId && $request->user()
                ? TechnicianProfile::withoutGlobalScopes()
                    ->where('store_id', $storeId)
                    ->where('user_id', $request->user()->id)
                    ->first()
                : null;

            if ($techProfile) {
                $routeMenuMap = [
                    'customers' => 'customers.*',
                    'technicians' => 'technicians.*',
                    'finances' => 'finances.*',
                    'reports' => 'reports.*',
                    'notifications' => 'notifications.*',
                    'activity_logs' => 'activity-logs.*',
                    'settings' => 'settings.*',
                    'subscriptions' => 'subscriptions.*',
                ];

                foreach ($routeMenuMap as $menuKey => $routePattern) {
                    if ($request->routeIs($routePattern) && $techProfile->canAccessMenu($menuKey)) {
                        return $next($request);
                    }
                }
            }
        }

        if (! $currentRole || ! in_array($currentRole, $roles, true)) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuka halaman ini.');
        }

        return $next($request);
    }
}
