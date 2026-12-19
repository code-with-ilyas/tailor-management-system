<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ShopSetting extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'key',
        'value',
        'group',
        'type',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Settings map for one branch (key => ['value'=>, 'type'=>]), cached 60s.
     * Explicit tenant resolution replaces global-scope dependence so cached
     * maps can never leak across tenants.
     *
     * @return array<string,array{value:?string,type:?string}>
     */
    public static function branchMap(int $branchId): array
    {
        return Cache::remember("shop_settings:branch:{$branchId}", 60, function () use ($branchId) {
            return static::withoutGlobalScopes()
                ->where('branch_id', $branchId)
                ->get(['key', 'value', 'type'])
                ->mapWithKeys(fn ($row) => [$row->key => ['value' => $row->value, 'type' => $row->type]])
                ->toArray();
        });
    }

    /**
     * Branch-less settings for one tenant (or platform rows when null).
     *
     * @return array<string,array{value:?string,type:?string}>
     */
    public static function globalMap(?int $tenantId = null): array
    {
        $cacheKey = 'shop_settings:global:' . ($tenantId ?? 'platform');

        return Cache::remember($cacheKey, 60, function () use ($tenantId) {
            return static::withoutGlobalScopes()
                ->whereNull('branch_id')
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId), fn ($q) => $q->whereNull('tenant_id'))
                ->get(['key', 'value', 'type'])
                ->mapWithKeys(fn ($row) => [$row->key => ['value' => $row->value, 'type' => $row->type]])
                ->toArray();
        });
    }

    public static function forgetCache(?int $branchId = null, ?int $tenantId = null): void
    {
        Cache::forget('shop_settings:global:platform');
        if ($branchId) {
            Cache::forget("shop_settings:branch:{$branchId}");
            Cache::forget("shop_settings:branch_tenant:{$branchId}");
        }
        if ($tenantId) {
            Cache::forget("shop_settings:global:{$tenantId}");
        }
    }

    private static function tenantIdForBranch(int $branchId): ?int
    {
        $tenantId = Cache::remember("shop_settings:branch_tenant:{$branchId}", 60, function () use ($branchId) {
            return Branch::withoutGlobalScopes()->whereKey($branchId)->value('tenant_id');
        });

        return $tenantId !== null ? (int) $tenantId : null;
    }

    /**
     * Get a setting value for a specific branch (falling back to the
     * tenant's branch-less settings, then platform defaults, then $default).
     */
    public static function getValue(string $key, $default = null, ?int $branchId = null)
    {
        $tenantId = $branchId ? static::tenantIdForBranch($branchId) : auth()->user()?->tenant_id;

        if ($branchId) {
            $branchSetting = static::branchMap($branchId)[$key] ?? null;
            if ($branchSetting && $branchSetting['value'] !== null && $branchSetting['value'] !== '') {
                return static::decodeValue($branchSetting['value'], $branchSetting['type']);
            }
        }

        if ($tenantId) {
            $tenantSetting = static::globalMap((int) $tenantId)[$key] ?? null;
            if ($tenantSetting && $tenantSetting['value'] !== null && $tenantSetting['value'] !== '') {
                return static::decodeValue($tenantSetting['value'], $tenantSetting['type']);
            }
        }

        $platformSetting = static::globalMap(null)[$key] ?? null;
        if ($platformSetting && $platformSetting['value'] !== null && $platformSetting['value'] !== '') {
            return static::decodeValue($platformSetting['value'], $platformSetting['type']);
        }

        return $default;
    }

    /**
     * Set or update a setting value.
     */
    public static function setValue(string $key, $value, ?int $branchId = null, string $group = 'general', string $type = 'text'): self
    {
        $storedValue = is_array($value) ? json_encode($value) : $value;
        $tenantId = $branchId ? static::tenantIdForBranch($branchId) : auth()->user()?->tenant_id;

        $setting = static::withoutGlobalScopes()->updateOrCreate(
            ['tenant_id' => $tenantId, 'branch_id' => $branchId, 'key' => $key],
            ['value' => $storedValue, 'group' => $group, 'type' => $type]
        );

        static::forgetCache($branchId, $tenantId !== null ? (int) $tenantId : null);

        return $setting;
    }

    protected static function decodeValue($value, ?string $type = null)
    {
        if ($type === 'json') {
            return json_decode($value, true) ?? [];
        }
        if ($type === 'boolean') {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        return $value;
    }
}
