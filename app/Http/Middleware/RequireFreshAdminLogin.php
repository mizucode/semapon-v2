<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireFreshAdminLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $session = $request->session();
        if ($session->has($guard->getName()) || $request->hasCookie($guard->getRecallerName())) {
            $user = $guard->user();
            $admin = $user?->isSuperAdmin();
            $expired = $session->get('dashboard_last_seen', now()->timestamp) < now()->subMinutes($admin ? 30 : 120)->timestamp;
            if ($user && ($user->status !== 'active' || $expired || ($admin && $session->get('admin_verified_id') !== $user->id))) {
                $guard->logout();
                $session->invalidate();
                $session->regenerateToken();

                return redirect()->route('login')->with('status', 'Sesi tidak berlaku. Silakan masuk kembali.');
            }
            if ($user) {
                $session->put('dashboard_last_seen', now()->timestamp);

                return app(AuthenticateSession::class)->handle($request, $next);
            }
        }

        return $next($request);
    }
}
