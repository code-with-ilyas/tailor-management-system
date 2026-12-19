<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use App\Models\Tenant;
use App\Services\BranchContext;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SetActiveBranch
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();
        $routeSlug = $request->route('tenantSlug');
        $tenant = null;

        // A slug storefront always wins. Logged-in tenant users can never
        // switch into another tenant through query parameters.
        if (is_string($routeSlug) && $routeSlug !== '') {
            $tenant = Tenant::where('slug', $routeSlug)->first();
        } elseif ($user && !$user->isMasterAdmin() && $user->tenant_id) {
            $tenant = Tenant::find($user->tenant_id);
        } elseif ($request->filled('client') && (!$user || $user->isMasterAdmin())) {
            $tenant = Tenant::where('slug', $request->query('client'))->first();
            if ($tenant) {
                TenantContext::setResolvedTenant($tenant);
            }
        } elseif (session('active_tenant_slug')) {
            $tenant = Tenant::where('slug', session('active_tenant_slug'))->first();
        }

        if ($request->has('branch')) {
            $branchQuery = Branch::withoutGlobalScopes()
                ->where('slug', $request->query('branch'))
                ->where('is_active', true);

            if ($tenant) {
                $branchQuery->where('tenant_id', $tenant->id);
            } elseif ($user && !$user->isMasterAdmin()) {
                $branchQuery->where('tenant_id', $user->tenant_id);
            }

            $branch = ($tenant || ($user && $user->isMasterAdmin())) ? $branchQuery->first() : null;
            if ($branch) {
                BranchContext::setResolvedBranch($branch);
                $tenant ??= $branch->tenant;
            }
        }

        $activeBranch = BranchContext::active();
        if ($tenant && $activeBranch && (int) $activeBranch->tenant_id !== (int) $tenant->id) {
            $activeBranch = Branch::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('is_active', true)
                ->orderByDesc('is_main')
                ->orderBy('display_order')
                ->orderBy('id')
                ->first();
            BranchContext::setResolvedBranch($activeBranch);
        }

        $allBranches = $tenant
            ? Branch::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('is_active', true)->orderBy('display_order')->orderBy('id')->get()
            : BranchContext::allActive();

        $activeTenant = $tenant ?: TenantContext::active() ?: $activeBranch?->tenant;
        $site = TenantContext::allFor($activeTenant?->id);

        View::share('activeBranch', $activeBranch);
        View::share('allBranches', $allBranches);
        View::share('activeTenant', $activeTenant);
        View::share('site', $site);

        return $next($request);
    }
}
