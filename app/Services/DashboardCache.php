<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Dashboard aggregate cache versioning.
 *
 * Aggregates are cached for 60 seconds per tenant+branch. Any write to
 * orders/payments/expenses/customers/designs/inventory/users bumps the
 * tenant version, so the next dashboard load recomputes immediately —
 * the 60s TTL is only a safety net, never a staleness window.
 */
class DashboardCache
{
    public static function version(?int $tenantId): int
    {
        return (int) Cache::get('dashboard:ver:' . ($tenantId ?? 'all'), 0)
            + (int) Cache::get('dashboard:ver:all', 0);
    }

    public static function key(?int $tenantId, ?int $branchId, string $date): string
    {
        return 'dashboard:agg:' . ($tenantId ?? 'all') . ':' . ($branchId ?? 'all') . ':' . $date . ':v' . static::version($tenantId);
    }

    public static function bump(?int $tenantId): void
    {
        Cache::increment('dashboard:ver:' . ($tenantId ?? 'all'));
    }
}
