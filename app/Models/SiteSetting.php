<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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

    public static function getValue(string $key, $default = null, ?int $tenantId = null)
    {
        if ($tenantId) {
            $row = static::where('tenant_id', $tenantId)->where('key', $key)->first();
            if ($row && $row->value !== null && $row->value !== '') {
                return $row->value;
            }
        }

        $global = static::whereNull('tenant_id')->where('key', $key)->first();
        if ($global && $global->value !== null && $global->value !== '') {
            return $global->value;
        }

        return $default;
    }

    public static function setValue(string $key, $value, ?int $tenantId = null): self
    {
        $stored = is_array($value) ? json_encode($value) : $value;

        return static::updateOrCreate(
            ['tenant_id' => $tenantId, 'key' => $key],
            ['value' => $stored]
        );
    }
}
