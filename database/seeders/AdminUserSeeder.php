<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BranchContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $branch = BranchContext::active();

        // Ensure default Tenant exists for the existing Super Admin shop account
        $defaultTenant = Tenant::updateOrCreate(
            ['email' => 'superadmin@tailorshop.com'],
            [
                'name' => $branch?->name ?? 'Bespoke Tailor',
                'slug' => 'bespoke-tailor',
                'owner_name' => 'Super Admin',
                'phone' => $branch?->phone ?? '+92 300 0000000',
                'shop_mode' => 'multiple',
                'branch_limit' => null,
                'status' => 'active',
                'subscription_type' => 'lifetime',
                'subscription_ends_at' => null,
                'grace_days' => 7,
                'features' => [
                    'orders' => true,
                    'tracking' => true,
                    'measurements' => true,
                    'designs' => true,
                    'payments' => true,
                    'reports' => true,
                    'ecommerce' => true,
                ],
            ]
        );

        if ($branch && !$branch->tenant_id) {
            $branch->update(['tenant_id' => $defaultTenant->id]);
        }

        User::updateOrCreate(
            ['email' => 'superadmin@tailorshop.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('Admin@2026!'),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
                'tenant_id' => $defaultTenant->id,
                'branch_id' => $branch?->id,
                'current_branch_id' => $branch?->id,
                'email_verified_at' => now(),
            ]
        );

        // Master Admin Account (Exclusive Control Over All Tenants & Branding)
        User::updateOrCreate(
            ['email' => 'masteradmin@bespoketailor.com'],
            [
                'name' => 'Master Admin',
                'password' => Hash::make('Master@2026!'),
                'role' => User::ROLE_MASTER_ADMIN,
                'is_active' => true,
                'tenant_id' => null,
                'branch_id' => null,
                'current_branch_id' => null,
                'email_verified_at' => now(),
            ]
        );
    }
}
