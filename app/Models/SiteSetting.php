<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'key',
        'value',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * All platform-level settings as key => value, cached for 60s.
     * Settings are read on nearly every page; one cached map replaces
     * a SELECT per key per request.
     *
     * @return array<string,?string>
     */
    public static function globalMap(): array
    {
        return Cache::remember('site_settings:global', 60, function () {
            return static::whereNull('tenant_id')->pluck('value', 'key')->toArray();
        });
    }

    /**
     * All settings for one tenant as key => value, cached for 60s.
     *
     * @return array<string,?string>
     */
    public static function tenantMap(int $tenantId): array
    {
        return Cache::remember("site_settings:tenant:{$tenantId}", 60, function () use ($tenantId) {
            return static::where('tenant_id', $tenantId)->pluck('value', 'key')->toArray();
        });
    }

    public static function forgetCache(?int $tenantId = null): void
    {
        Cache::forget('site_settings:global');
        if ($tenantId) {
            Cache::forget("site_settings:tenant:{$tenantId}");
        }
    }

    public static function getValue(string $key, $default = null, ?int $tenantId = null)
    {
        if ($tenantId) {
            $tenantValue = static::tenantMap($tenantId)[$key] ?? null;
            if ($tenantValue !== null && $tenantValue !== '') {
                return $tenantValue;
            }
        }

        $globalValue = static::globalMap()[$key] ?? null;
        if ($globalValue !== null && $globalValue !== '') {
            return $globalValue;
        }

        return $default;
    }

    public static function setValue(string $key, $value, ?int $tenantId = null): self
    {
        $stored = is_array($value) ? json_encode($value) : $value;

        $setting = static::updateOrCreate(
            ['tenant_id' => $tenantId, 'key' => $key],
            ['value' => $stored]
        );

        static::forgetCache($tenantId);

        return $setting;
    }
}
