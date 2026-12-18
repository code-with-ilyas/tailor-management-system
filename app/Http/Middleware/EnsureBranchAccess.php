<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBranchAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $user->isMasterAdmin()) {
            return $next($request);
        }

        if ($user->tenant_id && $user->tenant && $user->tenant->shop_mode === 'single') {
            if ($request->routeIs('branches.create', 'branches.store', 'branches.destroy')) {
                abort(403, 'Single-shop accounts cannot create or manage multiple branches.');
            }
        }

        return $next($request);
    }
}
