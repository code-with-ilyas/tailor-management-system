<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
     * Get a setting value for a specific branch (falling back to global, then default).
     */
    public static function getValue(string $key, $default = null, ?int $branchId = null)
    {
        if ($branchId) {
            $branchSetting = static::where('branch_id', $branchId)->where('key', $key)->first();
            if ($branchSetting && $branchSetting->value !== null && $branchSetting->value !== '') {
                return static::decodeValue($branchSetting);
            }
        }

        $globalSetting = static::whereNull('branch_id')->where('key', $key)->first();
        if ($globalSetting && $globalSetting->value !== null && $globalSetting->value !== '') {
            return static::decodeValue($globalSetting);
        }

        return $default;
    }

    /**
     * Set or update a setting value.
     */
    public static function setValue(string $key, $value, ?int $branchId = null, string $group = 'general', string $type = 'text'): self
    {
        $storedValue = is_array($value) ? json_encode($value) : $value;

        return static::updateOrCreate(
            ['branch_id' => $branchId, 'key' => $key],
            ['value' => $storedValue, 'group' => $group, 'type' => $type]
        );
    }

    protected static function decodeValue(self $setting)
    {
        if ($setting->type === 'json') {
            return json_decode($setting->value, true) ?? [];
        }
        if ($setting->type === 'boolean') {
            return filter_var($setting->value, FILTER_VALIDATE_BOOLEAN);
        }

        return $setting->value;
    }
}
