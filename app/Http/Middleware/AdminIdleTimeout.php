<?php

namespace App\Http\Middleware;

use App\Support\SecurityLog;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Signs admins out after a period of inactivity (config kdsu.admin_idle_minutes). */
class AdminIdleTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        $limit = max(5, (int) config('kdsu.admin_idle_minutes')) * 60;
        $session = $request->session();
        $last = (int) $session->get('admin_last_activity', 0);

        if (Filament::auth()->check() && $last > 0 && time() - $last > $limit) {
            SecurityLog::record('auth.idle_timeout');
            Filament::auth()->logout();
            $session->invalidate();
            $session->regenerateToken();

            return redirect()->to(Filament::getLoginUrl() ?? '/');
        }

        $session->put('admin_last_activity', time());

        return $next($request);
    }
}
