<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\BranchContext;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SaaS plan feature gate. Usage: ->middleware('feature:ecommerce')
 *
 * Tenant resolution: logged-in user's tenant, otherwise the active
 * storefront branch's tenant (public ecommerce/booking pages).
 * Master admin always passes. When no tenant can be resolved (fresh
 * install / single-shop), access is allowed.
 */
class EnsureTenantFeature
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $user = auth()->user();
        if ($user?->isMasterAdmin()) {
            return $next($request);
        }

        $tenant = $user?->tenant_id
            ? Tenant::find($user->tenant_id)
            : (TenantContext::active() ?? BranchContext::active()?->tenant);

        // Always work on a fresh copy: cached branch/tenant relations can
        // hold a stale plan after a plan change.
        if ($tenant) {
            $tenant = Tenant::find($tenant->id) ?? $tenant;
        }

        if (!$tenant) {
            return $next($request);
        }

        if (!$tenant->hasFeature($feature)) {
            $label = \App\Models\Plan::FEATURES[$feature] ?? ucfirst(str_replace('_', ' ', $feature));
            $message = "{$label} is not included in your current plan ({$tenant->plan?->name}). Please contact the administrator to upgrade.";

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 403);
            }

            if ($user) {
                return redirect()->route('dashboard')->with('error', $message);
            }

            return response()->view('errors.feature-unavailable', compact('message', 'label'), 403);
        }

        return $next($request);
    }
}
