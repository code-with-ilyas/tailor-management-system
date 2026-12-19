<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BranchContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Creates the default tenant, its main branch, the shop Admin and the
 * Master Admin. Passwords come from the environment
 * (ADMIN_PASSWORD / MASTER_ADMIN_PASSWORD); when unset a strong random
 * password is generated and printed ONCE in the console — nothing is
 * hardcoded in the repository.
 *
 * Fully idempotent: safe to re-run any number of times, including after
 * ADMIN_EMAIL / MASTER_ADMIN_EMAIL change in .env. Records are matched
 * by stable identity (tenant slug, user role+tenant), never by the
 * changeable email alone, so a re-seed updates the existing rows
 * instead of inserting duplicates or crashing on unique keys.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmail = env('ADMIN_EMAIL', 'admin@bespoketailor.local');
        $masterEmail = env('MASTER_ADMIN_EMAIL', 'master@bespoketailor.local');

        $branch = BranchContext::active();

        // ---------------------------------------------------------- tenant
        // Identity is the slug. Keying by email (the old behaviour) made
        // a changed ADMIN_EMAIL insert a second tenant with the same
        // slug and crash on tenants_slug_unique.
        $tenant = Tenant::withoutGlobalScopes()->where('slug', 'bespoke-tailor')->first()
            ?? Tenant::withoutGlobalScopes()->where('email', $adminEmail)->first()
            ?? new Tenant();

        $defaultsBranch = ($branch && (!$branch->tenant_id || !$tenant->exists || (int) $branch->tenant_id === (int) $tenant->id))
            ? $branch
            : null;

        if (!$tenant->exists) {
            $tenant->slug = 'bespoke-tailor';
        }

        $tenant->name = $defaultsBranch?->name ?? $tenant->name ?? 'Bespoke Tailor';
        $tenant->owner_name = $tenant->owner_name ?: 'Shop Admin';
        $tenant->phone = $defaultsBranch?->phone ?? $tenant->phone ?? '+92 300 0000000';
        $tenant->shop_mode = 'multiple';
        $tenant->branch_limit = null;
        $tenant->status = 'active';
        $tenant->subscription_type = 'lifetime';
        $tenant->subscription_ends_at = null;
        $tenant->grace_days = 7;
        // The seeded main shop runs on Pro with every module on; without
        // a plan the feature gates would lock Staff, Inventory, Expenses
        // and Bookings on a fresh install.
        $tenant->plan_id = Plan::where('slug', 'pro')->value('id') ?? $tenant->plan_id;
        $tenant->features = array_fill_keys(array_keys(Plan::FEATURES), true);
        $this->assignEmail($tenant, $adminEmail, 'tenant');
        $tenant->save();

        // ---------------------------------------------------------- branch
        $branch = $this->ensureMainBranch($tenant, $branch);

        // ------------------------------------------------------ shop admin
        $admins = User::withoutGlobalScopes()->where('tenant_id', $tenant->id)
            ->where('role', User::ROLE_ADMIN)
            ->orderBy('id')
            ->get();
        $admin = $admins->firstWhere('email', $adminEmail) ?? $admins->first();

        $adminPassword = env('ADMIN_PASSWORD') ?: Str::password(16);
        $admin = $this->upsertUser($admin, $adminEmail, [
            'name' => 'Shop Admin',
            'password' => Hash::make($adminPassword),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'tenant_id' => $tenant->id,
            'branch_id' => $branch?->id,
            'current_branch_id' => $branch?->id,
            'email_verified_at' => now(),
        ]);
        if (!env('ADMIN_PASSWORD')) {
            $this->command?->warn("Shop Admin: {$admin->email} / {$adminPassword}  (set ADMIN_PASSWORD in .env to choose your own)");
        }

        // ---------------------------------------------------- master admin
        $masters = User::withoutGlobalScopes()->where('role', User::ROLE_MASTER_ADMIN)
            ->orderBy('id')
            ->get();
        $master = $masters->firstWhere('email', $masterEmail) ?? $masters->first();

        $masterPassword = env('MASTER_ADMIN_PASSWORD') ?: Str::password(16);
        $master = $this->upsertUser($master, $masterEmail, [
            'name' => 'Master Admin',
            'password' => Hash::make($masterPassword),
            'role' => User::ROLE_MASTER_ADMIN,
            'is_active' => true,
            'tenant_id' => null,
            'branch_id' => null,
            'current_branch_id' => null,
            'email_verified_at' => now(),
        ]);
        if (!env('MASTER_ADMIN_PASSWORD')) {
            $this->command?->warn("Master Admin: {$master->email} / {$masterPassword}  (set MASTER_ADMIN_PASSWORD in .env to choose your own)");
        }
    }

    /**
     * Return the tenant's main branch, attaching the context branch when
     * it is unassigned, or creating a main branch when the tenant has
     * none (standalone --class run on a migrated-but-empty database).
     */
    private function ensureMainBranch(Tenant $tenant, ?Branch $contextBranch): ?Branch
    {
        if ($contextBranch && !$contextBranch->tenant_id) {
            $contextBranch->update(['tenant_id' => $tenant->id]);
            return $contextBranch;
        }

        if ($contextBranch && (int) $contextBranch->tenant_id === (int) $tenant->id) {
            return $contextBranch;
        }

        $branch = Branch::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('is_main')
            ->orderBy('id')
            ->first();

        if ($branch) {
            return $branch;
        }

        $slug = 'bespoke-tailor-main';
        $suffix = 1;
        while (Branch::withoutGlobalScopes()->where('slug', $slug)->exists()) {
            $slug = 'bespoke-tailor-main-' . (++$suffix);
        }

        return Branch::create([
            'tenant_id' => $tenant->id,
            'name' => $tenant->name ?: 'Bespoke Tailor',
            'slug' => $slug,
            'code' => 'MAIN',
            'phone' => $tenant->phone ?: '+92 300 0000000',
            'whatsapp' => $tenant->phone ?: '+92 300 0000000',
            'currency' => 'PKR',
            'currency_symbol' => 'Rs',
            'is_main' => true,
            'is_active' => true,
            'display_order' => 1,
        ]);
    }

    /**
     * Update the matched user (or adopt the account already holding the
     * email, or create a fresh one). The email is only changed when it
     * is free, so a re-seed can never crash on users_email_unique.
     */
    private function upsertUser(?User $existing, string $email, array $attributes): User
    {
        $user = $existing
            ?? User::withoutGlobalScopes()->where('email', $email)->first()
            ?? new User();

        $this->assignEmail($user, $email, 'user');
        $user->fill($attributes)->save();

        return $user;
    }

    /**
     * Set the email unless a different record already owns it (both
     * tenants.email and users.email are unique). Keeps re-seeding with
     * a changed env email crash-free; the login email then stays the
     * previous one and the operator is told why.
     */
    private function assignEmail(Tenant|User $record, string $email, string $label): void
    {
        $owner = $record::withoutGlobalScopes()
            ->where('email', $email)
            ->when($record->exists, fn ($q) => $q->whereKeyNot($record->getKey()))
            ->first();

        if ($owner) {
            $this->command?->warn(
                "AdminUserSeeder: email {$email} already belongs to another {$label}; keeping {$record->email}."
            );
            return;
        }

        $record->email = $email;
    }
}
