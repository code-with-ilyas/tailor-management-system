<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Daily subscription housekeeping.
 *
 * Lifecycle state is computed on the fly (Tenant::lifecycleState), so this
 * command's job is visibility: it records an activity entry the day a
 * trial is about to end, the day it expires into the grace period, and
 * the day grace ends (shop becomes read-only). Master admin sees these
 * in Activity Logs; each event is logged once per tenant per day.
 */
class SubscriptionCheckCommand extends Command
{
    protected $signature = 'subscriptions:check';

    protected $description = 'Log trial-ending / past-due / suspended subscription events (run daily via scheduler)';

    public function handle(): int
    {
        $today = Carbon::today();
        $logged = 0;

        Tenant::withoutGlobalScopes()->orderBy('id')->each(function (Tenant $tenant) use ($today, &$logged) {
            $state = $tenant->lifecycleState();

            if ($state === 'trial' && $tenant->trial_ends_at) {
                $daysLeft = $today->diffInDays($tenant->trial_ends_at->copy()->startOfDay(), false);
                if (in_array($daysLeft, [3, 1, 0], true)) {
                    $logged += $this->logOnce($tenant, 'trial_ending', "Trial for {$tenant->name} ends in {$daysLeft} day(s) ({$tenant->trial_ends_at->format('d M Y')}).");
                }
            }

            if ($state === 'past_due') {
                $logged += $this->logOnce($tenant, 'past_due', "{$tenant->name} is past due. Grace period ends {$tenant->graceEndsAt()?->format('d M Y')}.");
            }

            if ($state === 'suspended' && $tenant->status !== 'suspended') {
                // Suspended by expiry (not manual master-admin suspension).
                $logged += $this->logOnce($tenant, 'suspended', "{$tenant->name} subscription expired — shop is read-only until renewed.");
            }
        });

        $this->info("Subscription check complete. {$logged} event(s) logged.");

        return self::SUCCESS;
    }

    private function logOnce(Tenant $tenant, string $event, string $description): int
    {
        $exists = ActivityLog::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('module', 'subscription')
            ->where('action', $event)
            ->whereDate('created_at', Carbon::today())
            ->exists();

        if ($exists) {
            return 0;
        }

        ActivityLog::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => null,
            'user_id' => null,
            'action' => $event,
            'module' => 'subscription',
            'description' => $description,
            'ip_address' => null,
            'user_agent' => 'scheduler',
        ]);

        return 1;
    }
}
