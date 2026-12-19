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
        'approval_status',
        'approved_at',
        'subscription_type',
        'subscription_status',
        'subscription_ends_at',
        'trial_ends_at',
        'current_period_started_at',
        'grace_days',
        'features',
        'plan_id',
    ];

    protected $casts = [
        'branch_limit' => 'integer',
        'subscription_ends_at' => 'date',
        'trial_ends_at' => 'date',
        'current_period_started_at' => 'date',
        'approved_at' => 'datetime',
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

    public function subscriptionPayments()
    {
        return $this->hasMany(SubscriptionPayment::class)->latest('paid_at');
    }

    public function isPendingApproval(): bool
    {
        return ($this->approval_status ?? 'approved') === 'pending';
    }

    public function isApproved(): bool
    {
        return !$this->isPendingApproval();
    }

    public function graceEndsAt(): ?Carbon
    {
        if (!$this->subscription_ends_at) {
            return null;
        }

        return $this->subscription_ends_at->copy()->addDays($this->grace_days ?? 7)->startOfDay();
    }

    /**
     * Subscription lifecycle used by middleware, banners and master-admin UI.
     * Returns: pending_approval, trial, active, past_due or suspended.
     */
    public function lifecycleState(): string
    {
        if ($this->isPendingApproval()) {
            return 'pending_approval';
        }

        if ($this->status === 'suspended') {
            return 'suspended';
        }

        if ($this->subscription_type === 'lifetime') {
            return 'active';
        }

        $today = Carbon::today();

        if ($this->trial_ends_at && $today->lessThanOrEqualTo($this->trial_ends_at->copy()->startOfDay())) {
            return 'trial';
        }

        if ($this->isSubscriptionExpired()) {
            return 'suspended';
        }

        if ($this->isInGracePeriod()) {
            return 'past_due';
        }

        return 'active';
    }

    public function lifecycleLabel(): string
    {
        return match ($this->lifecycleState()) {
            'pending_approval' => 'Pending Approval',
            'trial' => 'Free Trial',
            'past_due' => 'Past Due (Grace Period)',
            'suspended' => 'Suspended',
            default => 'Active',
        };
    }

    public function isLocked(): bool
    {
        return in_array($this->lifecycleState(), ['pending_approval', 'suspended'], true);
    }

    public function isPastDue(): bool
    {
        return $this->lifecycleState() === 'past_due';
    }

    public function isOnTrial(): bool
    {
        return $this->lifecycleState() === 'trial';
    }

    public function daysRemaining(): ?int
    {
        $today = Carbon::today();
        $date = $this->isOnTrial() ? $this->trial_ends_at : $this->subscription_ends_at;

        if (!$date) {
            return null;
        }

        return max($today->diffInDays($date->copy()->startOfDay(), false), 0);
    }

    public function usageSummary(): array
    {
        $plan = $this->plan;

        return [
            'branches' => $this->branches()->count(),
            'branch_limit' => $this->effectiveBranchLimit(),
            'users' => $this->users()->count(),
            'user_limit' => $plan?->user_limit,
            'orders_this_month' => $this->ordersThisMonth(),
            'monthly_order_limit' => $plan?->monthly_order_limit,
        ];
    }

    public function syncSubscriptionStatus(): void
    {
        $state = $this->lifecycleState();
        if (($this->subscription_status ?? null) !== $state) {
            $this->forceFill(['subscription_status' => $state])->saveQuietly();
        }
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
