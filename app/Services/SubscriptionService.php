<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public function approve(Tenant $tenant, ?User $actor = null): Tenant
    {
        $updates = [
            'approval_status' => 'approved',
            'approved_at' => now(),
            'status' => 'active',
        ];

        // Approval starts the promised trial from today, so days spent
        // waiting for approval do not eat into the shop's 14 free days.
        if ($tenant->subscription_type !== 'lifetime') {
            $trialEnds = now()->startOfDay()->addDays(TenantOnboardingService::TRIAL_DAYS);
            $updates['subscription_type'] = 'expiring';
            $updates['trial_ends_at'] = $trialEnds;
            $updates['subscription_ends_at'] = $trialEnds;
            $updates['current_period_started_at'] = now()->toDateString();
        }

        $tenant->update($updates);
        $tenant->syncSubscriptionStatus();
        ActivityLog::record('update', 'tenants', "Shop {$tenant->name} approved.");

        return $tenant->fresh();
    }

    public function extendTrial(Tenant $tenant, int $days, ?User $actor = null): Tenant
    {
        $days = max(1, min($days, 365));
        $base = $tenant->trial_ends_at && $tenant->trial_ends_at->isFuture()
            ? $tenant->trial_ends_at->copy()
            : now()->startOfDay();
        $ends = $base->addDays($days);

        $tenant->update([
            'approval_status' => 'approved',
            'approved_at' => $tenant->approved_at ?: now(),
            'status' => 'active',
            'subscription_type' => 'expiring',
            'trial_ends_at' => $ends,
            'subscription_ends_at' => $ends,
            'current_period_started_at' => $tenant->current_period_started_at ?: now()->toDateString(),
        ]);
        $tenant->syncSubscriptionStatus();
        ActivityLog::record('update', 'tenants', "Trial for {$tenant->name} extended by {$days} days.");

        return $tenant->fresh();
    }

    public function changePlan(Tenant $tenant, Plan $plan, ?User $actor = null): Tenant
    {
        $tenant->update([
            'plan_id' => $plan->id,
            'branch_limit' => $tenant->shop_mode === 'single' ? 1 : $plan->branch_limit,
            'features' => $plan->features ?? [],
        ]);
        ActivityLog::record('update', 'plans', "Tenant {$tenant->name} moved to plan {$plan->name}.");

        return $tenant->fresh();
    }

    /**
     * Record a manual bank/cash subscription payment and extend the paid
     * period. Trial time already promised is preserved: paid days stack
     * after the current end date when it is still in the future.
     */
    public function recordManualPayment(Tenant $tenant, array $data, ?User $actor = null): SubscriptionPayment
    {
        return DB::transaction(function () use ($tenant, $data, $actor) {
            $plan = !empty($data['plan_id'])
                ? Plan::findOrFail($data['plan_id'])
                : ($tenant->plan ?: Plan::where('slug', 'starter')->firstOrFail());

            $paidAt = Carbon::parse($data['paid_at'] ?? now())->startOfDay();
            $currentEnd = $tenant->subscription_ends_at?->copy()->startOfDay();
            $periodStart = $currentEnd && $currentEnd->greaterThan($paidAt)
                ? $currentEnd->copy()->addDay()
                : $paidAt->copy();
            $billingDays = max(1, (int) ($data['billing_days'] ?? $plan->billing_days ?? 30));
            $periodEnd = $periodStart->copy()->addDays($billingDays - 1);

            $payment = SubscriptionPayment::create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'amount' => $data['amount'] ?? $plan->price ?? 0,
                'payment_method' => $data['payment_method'] ?? 'bank',
                'paid_at' => $paidAt,
                'period_started_at' => $periodStart,
                'period_ends_at' => $periodEnd,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $actor?->id ?? auth()->id(),
            ]);

            $tenant->update([
                'plan_id' => $plan->id,
                'branch_limit' => $tenant->shop_mode === 'single' ? 1 : $plan->branch_limit,
                'features' => $plan->features ?? [],
                'approval_status' => 'approved',
                'approved_at' => $tenant->approved_at ?: now(),
                'status' => 'active',
                'subscription_type' => 'expiring',
                'subscription_status' => 'active',
                'current_period_started_at' => $periodStart,
                'subscription_ends_at' => $periodEnd,
                'trial_ends_at' => null,
            ]);

            ActivityLog::record('create', 'subscriptions', "Manual subscription payment recorded for {$tenant->name}; period extended to {$periodEnd->format('d M Y')}.");

            return $payment;
        });
    }
}
