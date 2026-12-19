<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Design extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'name',
        'slug',
        'description',
        'image',
        'category',
        'gender',
        'price',
        'is_active',
        'display_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
        'display_order' => 'integer',
    ];

    // Auto generate a tenant-unique slug when one is not supplied.
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($design) {
            if (empty($design->slug)) {
                $design->slug = static::uniqueSlugForTenant($design->name, $design->tenant_id);
            }
        });
    }

    public static function uniqueSlugForTenant(string $name, ?int $tenantId, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'design';
        $slug = $base;
        $i = 2;

        while (static::withoutGlobalScopes()
            ->where('slug', $slug)
            ->where('tenant_id', $tenantId)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    // Relationships
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    public function scopeByGender($query, $gender)
    {
        return $query->where('gender', $gender);
    }

    // Get image URL
    public function getImageUrlAttribute()
    {
        if ($this->image) {
            return asset('storage/designs/' . $this->image);
        }
        return asset('images/default-design.jpg');
    }

    // Get formatted price
    public function getFormattedPriceAttribute()
    {
        return \App\Support\Money::format($this->price);
    }
}