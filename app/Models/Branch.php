<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Branch extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'name',
        'slug',
        'code',
        'tagline',
        'description',
        'logo',
        'hero_image',
        'phone',
        'whatsapp',
        'email',
        'address',
        'city',
        'country',
        'currency',
        'currency_symbol',
        'opening_hours',
        'map_url',
        'is_main',
        'is_active',
        'display_order',
    ];

    protected $casts = [
        'is_main' => 'boolean',
        'is_active' => 'boolean',
        'display_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('tenant_branches', function ($query) {
            $user = auth()->user();
            if ($user && !$user->isMasterAdmin() && $user->tenant_id) {
                $query->where('branches.tenant_id', $user->tenant_id);
            }
        });

        static::creating(function (Branch $branch) {
            if (empty($branch->slug)) {
                $branch->slug = Str::slug($branch->name);
            }
            if (empty($branch->code)) {
                $branch->code = strtoupper(Str::slug($branch->name, '_'));
            }
        });
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('display_order')->orderBy('id');
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }

    public function designs()
    {
        return $this->hasMany(Design::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function settings()
    {
        return $this->hasMany(ShopSetting::class);
    }
}
