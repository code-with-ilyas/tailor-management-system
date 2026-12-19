<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Subscription lifecycle gate.
 *
 * - Trial / active: full access.
 * - Past due (inside 7-day grace): full access; the layout shows a banner.
 * - Pending approval / suspended / expired after grace: read-only lock.
 *   The user stays signed in, can open the subscription page and lock
 *   screen, and every write is blocked until the shop is reactivated.
 */
class EnsureTenantActive
{
    private const WRITE_ALLOWED_ROUTES = [
        'logout',
        'profile.update',
        'account.profile.update',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $user->isMasterAdmin() || !$user->tenant_id || !$user->tenant) {
            return $next($request);
        }

        $tenant = $user->tenant;
        $tenant->syncSubscriptionStatus();

        if (!$tenant->isLocked()) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();

        // Read-only means records stay visible; only changes are paused.
        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            return $next($request);
        }

        if (in_array($routeName, self::WRITE_ALLOWED_ROUTES, true)) {
            return $next($request);
        }

        $message = $tenant->isPendingApproval()
            ? "Your shop {$tenant->name} is waiting for approval. You will be able to start as soon as it is approved."
            : "Your shop {$tenant->name} is suspended because the subscription has ended. Please renew to continue.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => $message], 423);
        }

        return redirect()->route('subscription.locked')->with('error', $message . ' Changes are locked until renewal.');
    }
}
