<?php

namespace App\Http\Middleware;

use App\Models\Customer;
use App\Services\StorefrontContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CustomerAuth
{
    /**
     * Storefront account gate. A customer-guard login is valid only for
     * the shop it was created under: opening another tenant's /shop/{slug}
     * account pages signs the foreign customer out and asks for that
     * shop's own login instead of leaking orders or measurements.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $customer = auth()->guard('customer')->user();
        $tenant = StorefrontContext::tenant();

        if (!$customer instanceof Customer
            || !$customer->is_active
            || ($tenant && (int) $customer->tenant_id !== (int) $tenant->id)) {
            if ($customer) {
                auth()->guard('customer')->logout();
            }

            return redirect()->to(storefront_route('login'))
                ->with('error', 'Please log in to your account for this shop.');
        }

        return $next($request);
    }
}
