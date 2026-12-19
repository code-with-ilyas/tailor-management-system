<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Optional demo staff accounts for local evaluation only.
 * Runs only when SEED_DEMO_USERS=true; the shared demo password comes
 * from DEMO_USER_PASSWORD or is generated and printed once.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Demo data must never seed in production.
        if (app()->environment('production')) {
            return;
        }

        if (!filter_var(env('SEED_DEMO_USERS', false), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        $tenant = Tenant::orderBy('id')->first();
        $branch = Branch::withoutGlobalScopes()->orderByDesc('is_main')->orderBy('id')->first();
        $password = env('DEMO_USER_PASSWORD') ?: Str::password(12);

        $staff = [
            ['Store Manager', 'manager@bespoketailor.local', User::ROLE_MANAGER],
            ['Master Tailor', 'tailor@bespoketailor.local', User::ROLE_TAILOR],
            ['Cashier', 'cashier@bespoketailor.local', User::ROLE_CASHIER],
        ];

        foreach ($staff as [$name, $email, $role]) {
            User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make($password),
                'phone' => '03000000000',
                'role' => $role,
                'is_active' => true,
                'tenant_id' => $tenant?->id,
                'branch_id' => $branch?->id,
                'current_branch_id' => $branch?->id,
                'email_verified_at' => now(),
            ]);
        }

        if (!env('DEMO_USER_PASSWORD')) {
            $this->command?->warn("Demo staff password (manager/tailor/cashier @bespoketailor.local): {$password}");
        }
    }
}
