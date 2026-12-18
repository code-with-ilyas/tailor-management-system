<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
 use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Schema;

/**
 * Tenant + branch isolation for shop-owned records.
 *
 * - Guests / console / seeders: no restriction (public storefront reads).
 * - Master admin: no restriction (global SaaS control).
 * - Tenant users: only their tenant's rows. Staff assigned to a branch
 *   (everyone except admin/manager) only see that branch's rows.
 *
 * Because route-model binding and findOrFail use the scoped query,
 * cross-tenant IDs resolve to 404.
 */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = auth()->user();

        if (!$user || $user->isMasterAdmin() || !$user->tenant_id) {
            return;
        }

        $table = $model->getTable();
        $builder->where($table . '.tenant_id', $user->tenant_id);

        if ($user->branch_id && !in_array($user->role, ['admin', 'manager'], true)
            && Schema::hasColumn($table, 'branch_id')) {
            $builder->where($table . '.branch_id', $user->branch_id);
        }
    }
}
