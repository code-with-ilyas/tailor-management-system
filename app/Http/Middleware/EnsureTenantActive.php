<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $user->isMasterAdmin()) {
            return $next($request);
        }

        if ($user->tenant_id && $user->tenant) {
            $tenant = $user->tenant;
            if ($tenant->isSuspended()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'email' => 'Your shop account (' . $tenant->name . ') is currently suspended. Please contact Master Admin.',
                ]);
            }

            if ($tenant->isSubscriptionExpired()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'email' => 'Your subscription for ' . $tenant->name . ' (including 7-day grace period) has expired. Please renew.',
                ]);
            }
        }

        return $next($request);
    }
}
