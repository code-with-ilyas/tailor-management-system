<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Tenant extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'owner_name',
        'email',
        'phone',
        'shop_mode',
        'branch_limit',
        'status',
        'subscription_type',
        'subscription_ends_at',
        'grace_days',
        'features',
        'plan_id',
    ];

    protected $casts = [
        'branch_limit' => 'integer',
        'subscription_ends_at' => 'date',
        'grace_days' => 'integer',
        'features' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (Tenant $tenant) {
            if (empty($tenant->slug)) {
                $base = Str::slug($tenant->name);
                $slug = $base;
                $i = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base . '-' . $i++;
                }
                $tenant->slug = $slug;
            }
        });
    }

    public function branches()
    {
        return $this->hasMany(Branch::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function siteSettings()
    {
        return $this->hasMany(SiteSetting::class);
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function isSubscriptionExpired(): bool
    {
        if ($this->subscription_type === 'lifetime' || !$this->subscription_ends_at) {
            return false;
        }

        $graceEnd = $this->subscription_ends_at->copy()->addDays($this->grace_days ?? 7);

        return Carbon::today()->greaterThan($graceEnd);
    }

    public function isInGracePeriod(): bool
    {
        if ($this->subscription_type === 'lifetime' || !$this->subscription_ends_at) {
            return false;
        }

        return Carbon::today()->greaterThan($this->subscription_ends_at) && !$this->isSubscriptionExpired();
    }

    public function isActiveWithGrace(): bool
    {
        return !$this->isSuspended() && !$this->isSubscriptionExpired();
    }

    /** Effective branch cap: plan limit wins, then shop_mode, then legacy column. */
    public function effectiveBranchLimit(): ?int
    {
        if ($this->shop_mode === 'single') {
            return 1;
        }

        if ($this->plan_id) {
            $plan = $this->relationLoaded('plan') ? $this->plan : $this->plan()->first();
            if ($plan) {
                return $plan->branch_limit;
            }
        }

        return $this->branch_limit;
    }

    public function canAddBranch(): bool
    {
        $limit = $this->effectiveBranchLimit();
        if ($limit === null) {
            return true;
        }

        return $this->branches()->count() < $limit;
    }

    public function canAddUser(): bool
    {
        $limit = $this->plan?->user_limit;
        if ($limit === null) {
            return true;
        }

        return $this->users()->count() < $limit;
    }

    public function ordersThisMonth(): int
    {
        return Order::withoutGlobalScopes()
            ->where('tenant_id', $this->id)
            ->whereYear('order_date', now()->year)
            ->whereMonth('order_date', now()->month)
            ->count();
    }

    public function canCreateOrder(): bool
    {
        $limit = $this->plan?->monthly_order_limit;
        if ($limit === null) {
            return true;
        }

        return $this->ordersThisMonth() < $limit;
    }

    public function hasFeature(string $feature): bool
    {
        if ($this->plan_id) {
            $plan = $this->relationLoaded('plan') ? $this->plan : $this->plan()->first();
            if ($plan) {
                return $plan->hasFeature($feature);
            }
        }

        $features = $this->features ?? [];
        if (empty($features)) {
            return true;
        }

        return !empty($features[$feature]);
    }
}
