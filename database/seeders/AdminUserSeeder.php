<?php

namespace Database\Seeders;

use App\Models\Branch;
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
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $branch = BranchContext::active();

        $defaultTenant = Tenant::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@bespoketailor.local')],
            [
                'name' => $branch?->name ?? 'Bespoke Tailor',
                'slug' => 'bespoke-tailor',
                'owner_name' => 'Shop Admin',
                'phone' => $branch?->phone ?? '+92 300 0000000',
                'shop_mode' => 'multiple',
                'branch_limit' => null,
                'status' => 'active',
                'subscription_type' => 'lifetime',
                'subscription_ends_at' => null,
                'grace_days' => 7,
                // The seeded main shop runs on Pro with every module on;
                // without a plan the feature gates would lock Staff,
                // Inventory, Expenses and Bookings on a fresh install.
                'plan_id' => \App\Models\Plan::where('slug', 'pro')->value('id'),
                'features' => array_fill_keys(array_keys(\App\Models\Plan::FEATURES), true),
            ]
        );

        if ($branch && !$branch->tenant_id) {
            $branch->update(['tenant_id' => $defaultTenant->id]);
        }

        $adminPassword = env('ADMIN_PASSWORD') ?: Str::password(16);
        $admin = User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@bespoketailor.local')],
            [
                'name' => 'Shop Admin',
                'password' => Hash::make($adminPassword),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
                'tenant_id' => $defaultTenant->id,
                'branch_id' => $branch?->id,
                'current_branch_id' => $branch?->id,
                'email_verified_at' => now(),
            ]
        );
        if (!env('ADMIN_PASSWORD')) {
            $this->command?->warn("Shop Admin created: {$admin->email} / {$adminPassword}  (set ADMIN_PASSWORD in .env to choose your own)");
        }

        $masterPassword = env('MASTER_ADMIN_PASSWORD') ?: Str::password(16);
        $master = User::updateOrCreate(
            ['email' => env('MASTER_ADMIN_EMAIL', 'master@bespoketailor.local')],
            [
                'name' => 'Master Admin',
                'password' => Hash::make($masterPassword),
                'role' => User::ROLE_MASTER_ADMIN,
                'is_active' => true,
                'tenant_id' => null,
                'branch_id' => null,
                'current_branch_id' => null,
                'email_verified_at' => now(),
            ]
        );
        if (!env('MASTER_ADMIN_PASSWORD')) {
            $this->command?->warn("Master Admin created: {$master->email} / {$masterPassword}  (set MASTER_ADMIN_PASSWORD in .env to choose your own)");
        }
    }
}
