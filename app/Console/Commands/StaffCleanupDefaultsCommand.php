<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Safe cleanup of default/demo staff accounts left over from old
 * seeders (admin@tailor.com, superadmin@tailorshop.com, ...).
 *
 * Default run is a DRY RUN: it only lists candidates and deletes
 * nothing. `--force` asks for confirmation, then deletes them.
 *
 * The real shop Admin (ADMIN_EMAIL) and Master Admin
 * (MASTER_ADMIN_EMAIL) from .env are NEVER listed or deleted, and a
 * tenant's only remaining admin is never deleted either — the shop
 * must always keep a working admin login.
 */
class StaffCleanupDefaultsCommand extends Command
{
    protected $signature = 'staff:cleanup-defaults
        {--force : Actually delete after confirmation (default is a dry-run list)}';

    protected $description = 'List (dry-run) or delete default/demo staff accounts from old seeders';

    /** Emails created by old/default seeders (never real staff). */
    private const DEMO_EMAILS = [
        'admin@tailor.com',
        'manager@tailor.com',
        'tailor@tailor.com',
        'cashier@tailor.com',
        'superadmin@tailorshop.com',
        'masteradmin@bespoketailor.com',
        'manager@bespoketailor.local',
        'tailor@bespoketailor.local',
        'cashier@bespoketailor.local',
    ];

    /** Domains that only ever hold demo/test accounts. */
    private const DEMO_DOMAINS = [
        'example.com', 'example.org', 'example.net', 'test.local',
    ];

    public function handle(): int
    {
        $protected = $this->protectedEmails();

        $candidates = User::withoutGlobalScopes()
            ->where('role', '!=', User::ROLE_CUSTOMER)
            ->whereNotIn('email', $protected)
            ->where(function ($q) {
                $q->whereIn('email', self::DEMO_EMAILS);
                foreach (self::DEMO_DOMAINS as $domain) {
                    $q->orWhere('email', 'like', '%@' . $domain);
                }
            })
            ->orderBy('id')
            ->get();

        if ($candidates->isEmpty()) {
            $this->info('No default/demo staff accounts found. Staff list is already clean.');

            return self::SUCCESS;
        }

        $rows = [];
        $deletable = [];
        foreach ($candidates as $user) {
            $skipReason = $this->skipReason($user);
            if ($skipReason === null) {
                $deletable[] = $user;
            }
            $rows[] = [
                $user->id,
                $user->name,
                $user->email,
                $user->role,
                $user->tenant?->slug ?? ($user->tenant_id ?: '—'),
                $user->last_login_at?->format('d M Y') ?? 'never',
                $skipReason ?? 'Delete',
            ];
        }

        $this->table(['ID', 'Name', 'Email', 'Role', 'Tenant', 'Last Login', 'Action'], $rows);
        $this->line('Default/demo staff candidates: ' . $candidates->count() . ' (deletable: ' . count($deletable) . ')');
        $this->line('Protected (never touched): ' . implode(', ', $protected));

        if (!$this->option('force')) {
            $this->warn('Dry run only — nothing was deleted. Run with --force to delete the accounts marked Delete.');

            return self::SUCCESS;
        }

        if ($deletable === []) {
            $this->warn('Nothing deletable — every candidate is protected by a safety rule above.');

            return self::SUCCESS;
        }

        if (!$this->confirm('Delete ' . count($deletable) . ' default/demo staff account(s)? Their orders keep working (creator/assignee becomes empty).')) {
            $this->info('Cancelled — nothing was deleted.');

            return self::SUCCESS;
        }

        $deleted = 0;
        foreach ($deletable as $user) {
            try {
                DB::transaction(function () use ($user) {
                    if (method_exists($user, 'tokens')) {
                        $user->tokens()->delete();
                    }
                    $user->delete();
                });
                $deleted++;
                $this->line("Deleted: {$user->email} ({$user->role})");
            } catch (\Throwable $e) {
                $this->warn("Skipped {$user->email}: " . $e->getMessage());
            }
        }

        $this->info("Done. Deleted {$deleted} default/demo staff account(s).");

        return self::SUCCESS;
    }

    /** Emails that must never be cleaned: the env Admin + Master Admin. */
    private function protectedEmails(): array
    {
        return array_values(array_unique(array_filter(array_map(
            fn ($email) => $email ? strtolower(trim($email)) : null,
            [
                env('ADMIN_EMAIL', 'admin@bespoketailor.local'),
                env('MASTER_ADMIN_EMAIL', 'master@bespoketailor.local'),
                'admin@bespoketailor.local',
                'master@bespoketailor.local',
            ]
        ))));
    }

    /** Safety rules that keep an account even when it looks like demo. */
    private function skipReason(User $user): ?string
    {
        // Never leave a shop without an admin login.
        if ($user->role === User::ROLE_ADMIN && $user->tenant_id) {
            $otherAdmins = User::withoutGlobalScopes()
                ->where('tenant_id', $user->tenant_id)
                ->where('role', User::ROLE_ADMIN)
                ->whereKeyNot($user->getKey())
                ->count();
            if ($otherAdmins === 0) {
                return 'Skip: only admin of this shop';
            }
        }

        // Never delete the last master admin.
        if ($user->role === User::ROLE_MASTER_ADMIN) {
            $otherMasters = User::withoutGlobalScopes()
                ->where('role', User::ROLE_MASTER_ADMIN)
                ->whereKeyNot($user->getKey())
                ->count();
            if ($otherMasters === 0) {
                return 'Skip: only master admin';
            }
        }

        return null;
    }
}
