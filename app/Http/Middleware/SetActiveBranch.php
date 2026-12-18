<?php

namespace App\Http\Middleware;

use App\Models\Branch;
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
        // Storefront tenant selection is for guests (and master admin preview);
        // a logged-in tenant user can never switch into another tenant.
        if ($request->filled('client') && (!auth()->check() || auth()->user()->isMasterAdmin())) {
            TenantContext::setActiveBySlug($request->query('client'));
        }

        if ($request->has('branch')) {
            $branch = Branch::where('slug', $request->query('branch'))
                ->where('is_active', true)
                ->first();
            if ($branch) {
                BranchContext::setActive($branch);
            }
        }

        $activeBranch = BranchContext::active();
        $allBranches = BranchContext::allActive();
        $activeTenant = TenantContext::active();
        $site = TenantContext::allFor($activeTenant?->id);

        View::share('activeBranch', $activeBranch);
        View::share('allBranches', $allBranches);
        View::share('activeTenant', $activeTenant);
        View::share('site', $site);

        return $next($request);
    }
}
