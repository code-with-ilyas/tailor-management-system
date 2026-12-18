<?php

namespace App\Models\Concerns;

use App\Models\Branch;
use App\Models\Scopes\TenantScope;
use App\Services\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

/**
 * Applies TenantScope and stamps tenant_id / branch_id on creation so new
 * records always land inside the creator's tenant and branch.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function ($model) {
            // Re-entrancy guard: resolving the active branch may itself
            // create records (default branch/settings) — never recurse.
            static $resolving = false;
            if ($resolving) {
                return;
            }
            $resolving = true;

            try {
            $user = auth()->user();

            if (Schema::hasColumn($model->getTable(), 'branch_id') && empty($model->branch_id)) {
                $model->branch_id = $user?->branch_id ?? BranchContext::active()?->id;
            }

            if (empty($model->tenant_id)) {
                $model->tenant_id = $user?->tenant_id
                    ?? ($model->branch_id ? Branch::withoutGlobalScopes()->find($model->branch_id)?->tenant_id : null);
            }
            } finally {
                $resolving = false;
            }
        });
    }

    public function tenant()
    {
        return $this->belongsTo(\App\Models\Tenant::class);
    }

    /** Escape hatch for master-admin / system queries that must span tenants. */
    public static function acrossTenants(): Builder
    {
        return static::withoutGlobalScope(TenantScope::class);
    }
}
