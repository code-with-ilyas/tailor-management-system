<?php

use Illuminate\Support\Facades\Route;

if (!function_exists('storefront_route')) {
    /**
     * Generate a storefront URL that stays inside the resolved tenant shop.
     * Slug routes (/shop/{tenantSlug}/...) are used whenever a tenant slug
     * is present; legacy /ecommerce URLs remain the fallback.
     */
    function storefront_route(string $name, $parameters = [], bool $absolute = true): string
    {
        $request = request();
        $slug = $request?->route('tenantSlug');

        if (!$slug) {
            $user = auth()->user();
            if ($user && !$user->isMasterAdmin() && $user->tenant_id) {
                $slug = $user->tenant?->slug;
            }
        }

        if (!$slug) {
            $slug = $request?->attributes->get('storefront_tenant')?->slug
                ?: session('active_tenant_slug');
        }

        if ($slug && Route::has('storefront.' . $name)) {
            $params = is_array($parameters) ? $parameters : [$parameters];

            return route('storefront.' . $name, array_merge(['tenantSlug' => $slug], $params), $absolute);
        }

        if (Route::has('ecommerce.' . $name)) {
            return route('ecommerce.' . $name, $parameters, $absolute);
        }

        return route($name, $parameters, $absolute);
    }
}
