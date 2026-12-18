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
        if ($request->filled('client')) {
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
