<?php

namespace App\Http\Middleware;

use App\Services\StorefrontContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ResolveStorefrontTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $slug = $request->route('tenantSlug');
        $tenant = StorefrontContext::resolve($request, is_string($slug) ? $slug : null);

        if ($tenant && $tenant->isLocked()) {
            $message = $tenant->isPendingApproval()
                ? 'This shop is waiting for approval and is not open yet.'
                : 'This shop is currently unavailable. Please contact the shop directly.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 403);
            }

            return response()->view('errors.feature-unavailable', [
                'message' => $message,
                'label' => 'Shop Unavailable',
            ], 403);
        }

        View::share('storefrontTenant', $tenant);
        View::share('storefrontBranch', StorefrontContext::branch());
        View::share('activeTenant', $tenant);
        View::share('activeBranch', StorefrontContext::branch());

        return $next($request);
    }
}
