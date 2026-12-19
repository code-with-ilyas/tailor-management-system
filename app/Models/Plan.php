<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Plan extends Model
{
    use HasFactory;

    /** Feature keys understood across the system. */
    public const FEATURES = [
        'customers' => 'Customers',
        'designs' => 'Designs',
        'measurements' => 'Measurements',
        'orders' => 'Orders',
        'tracking' => 'Tracking (A-F)',
        'payments' => 'Payments',
        'invoices' => 'Invoices',
        'inventory' => 'Inventory & Suppliers',
        'staff' => 'Staff Attendance & Payouts',
        'expenses' => 'Expenses & Cash Closing',
        'bookings' => 'Online Bookings',
        'reports' => 'Reports',
        'reports_advanced' => 'Advanced Reports & Export',
        'ecommerce' => 'Online Shop (Ecommerce)',
    ];

    protected $fillable = [
        'name', 'slug', 'price', 'billing_days', 'branch_limit', 'user_limit',
        'monthly_order_limit', 'features', 'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'billing_days' => 'integer',
        'branch_limit' => 'integer',
        'user_limit' => 'integer',
        'monthly_order_limit' => 'integer',
        'features' => 'array',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Plan $plan) {
            if (empty($plan->slug)) {
                $base = Str::slug($plan->name);
                $slug = $base;
                $i = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base . '-' . $i++;
                }
                $plan->slug = $slug;
            }
        });
    }

    public function tenants()
    {
        return $this->hasMany(Tenant::class);
    }

    public function hasFeature(string $feature): bool
    {
        $features = $this->features ?? [];
        // A plan with no feature map means "everything" (legacy safety).
        if (empty($features)) {
            return true;
        }

        return !empty($features[$feature]);
    }

    public function limitLabel(?int $limit): string
    {
        return $limit === null ? 'Unlimited' : (string) $limit;
    }
}
