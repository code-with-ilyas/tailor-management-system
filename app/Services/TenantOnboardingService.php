<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\Design;
use App\Models\Plan;
use App\Models\ShopSetting;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TenantOnboardingService
{
    public const TRIAL_DAYS = 14;

    /**
     * Create a shop tenant, its main branch and owner admin, then seed the
     * small starter catalogue/settings a tailor needs on day one.
     *
     * @return array{tenant:Tenant,branch:Branch,user:User,auto_approved:bool}
     */
    public function register(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $plan = $this->starterPlan();
            $autoApproved = $this->autoApproveEnabled();
            $today = now()->startOfDay();
            $trialEnds = $today->copy()->addDays(self::TRIAL_DAYS);

            $tenant = Tenant::create([
                'name' => trim($data['shop_name']),
                'slug' => $this->uniqueTenantSlug($data['shop_name']),
                'owner_name' => trim($data['owner_name']),
                'email' => strtolower(trim($data['email'])),
                'phone' => $data['phone'] ?? null,
                'shop_mode' => 'single',
                'branch_limit' => $plan->branch_limit ?? 1,
                'plan_id' => $plan->id,
                'status' => 'active',
                'approval_status' => $autoApproved ? 'approved' : 'pending',
                'approved_at' => $autoApproved ? now() : null,
                'subscription_type' => 'expiring',
                'subscription_status' => $autoApproved ? 'trial' : 'pending_approval',
                'subscription_ends_at' => $trialEnds,
                'trial_ends_at' => $trialEnds,
                'current_period_started_at' => $today,
                'grace_days' => 7,
                'features' => $plan->features ?? [],
            ]);

            $branch = Branch::create([
                'tenant_id' => $tenant->id,
                'name' => trim($data['branch_name'] ?? $data['shop_name']),
                'slug' => Str::slug(($data['branch_name'] ?? $data['shop_name']) . '-' . $tenant->id),
                // branches.code is globally unique, so every shop needs its own.
                'code' => $this->uniqueBranchCode($tenant->id),
                'tagline' => 'Master Craftsmanship & Bespoke Tailoring',
                'description' => 'Precision-cut garments tailored to your exact measurements.',
                'phone' => $data['phone'] ?? null,
                'whatsapp' => $data['whatsapp'] ?? ($data['phone'] ?? null),
                'email' => strtolower(trim($data['email'])),
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? 'Lahore',
                'country' => 'Pakistan',
                'currency' => 'PKR',
                'currency_symbol' => 'Rs',
                'opening_hours' => 'Mon - Sat: 10:00 AM - 9:00 PM',
                'is_main' => true,
                'is_active' => true,
                'display_order' => 1,
            ]);

            $user = User::create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'current_branch_id' => $branch->id,
                'name' => trim($data['owner_name']),
                'email' => strtolower(trim($data['email'])),
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            $this->seedStarterData($tenant, $branch);

            ActivityLog::record('create', 'tenants', "Shop {$tenant->name} registered on a 14-day trial.");

            return [
                'tenant' => $tenant->fresh(['plan', 'branches']),
                'branch' => $branch,
                'user' => $user,
                'auto_approved' => $autoApproved,
            ];
        });
    }

    private function uniqueBranchCode(int $tenantId): string
    {
        $code = 'MAIN-' . $tenantId;
        $i = 2;
        while (Branch::withoutGlobalScopes()->where('code', $code)->exists()) {
            $code = 'MAIN-' . $tenantId . '-' . $i++;
        }

        return $code;
    }

    public function autoApproveEnabled(): bool
    {
        $value = SiteSetting::getValue('shop_registration_auto_approve', '1', null);

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public function starterPlan(): Plan
    {
        return Plan::firstOrCreate(
            ['slug' => 'starter'],
            [
                'name' => 'Starter',
                'price' => 0,
                'billing_days' => 30,
                'branch_limit' => 1,
                'user_limit' => 3,
                'monthly_order_limit' => 100,
                'features' => [
                    'customers' => true, 'designs' => true, 'measurements' => true,
                    'orders' => true, 'tracking' => true, 'payments' => true,
                    'invoices' => true, 'inventory' => false, 'staff' => false,
                    'expenses' => false, 'bookings' => false, 'reports' => true,
                    'reports_advanced' => false, 'ecommerce' => false,
                ],
                'is_active' => true,
            ]
        );
    }

    private function seedStarterData(Tenant $tenant, Branch $branch): void
    {
        $designs = [
            ['name' => 'Shalwar Kameez Classic', 'category' => 'Shalwar Kameez', 'gender' => 'Male', 'price' => 4500, 'description' => 'Classic stitched shalwar kameez with custom measurements.'],
            ['name' => 'Formal Shirt', 'category' => 'Shirt', 'gender' => 'Male', 'price' => 2500, 'description' => 'Formal shirt stitching with collar and cuff options.'],
            ['name' => 'Formal Trouser', 'category' => 'Trouser', 'gender' => 'Male', 'price' => 2800, 'description' => 'Tailored trouser with precise waist and length fitting.'],
            ['name' => 'Waistcoat Classic', 'category' => 'Waistcoat', 'gender' => 'Male', 'price' => 5500, 'description' => 'Classic waistcoat for formal and festive wear.'],
            ['name' => 'Sherwani Premium', 'category' => 'Sherwani', 'gender' => 'Male', 'price' => 18000, 'description' => 'Premium sherwani tailoring for wedding occasions.'],
            ['name' => 'Kurta Pajama', 'category' => 'Kurta', 'gender' => 'Male', 'price' => 3800, 'description' => 'Comfortable kurta pajama stitched to saved measurements.'],
        ];

        foreach ($designs as $index => $design) {
            Design::withoutGlobalScopes()->updateOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'slug' => Design::uniqueSlugForTenant($design['name'], $tenant->id),
                ],
                [
                    'branch_id' => $branch->id,
                    'name' => $design['name'],
                    'description' => $design['description'],
                    'category' => $design['category'],
                    'gender' => $design['gender'],
                    'price' => $design['price'],
                    'is_active' => true,
                    'display_order' => $index + 1,
                ]
            );
        }

        ShopSetting::setValue('expense_categories', [
            'Rent', 'Utilities', 'Fabric Purchase', 'Buttons & Accessories',
            'Machine Maintenance', 'Transport', 'Tea & Refreshments', 'Marketing', 'Other',
        ], $branch->id, 'expenses', 'json');
        ShopSetting::setValue('delivery_fee', '0', $branch->id, 'storefront', 'text');
        ShopSetting::setValue('whatsapp_number', $branch->whatsapp ?: $branch->phone ?: '', $branch->id, 'notifications', 'text');
        ShopSetting::setValue('footer_about', 'Precision tailoring with saved measurements, honest baqaya tracking and ready updates.', $branch->id, 'general', 'textarea');

        SiteSetting::setValue('brand_name', $tenant->name, $tenant->id);
        SiteSetting::setValue('brand_accent', 'Tailor', $tenant->id);
        SiteSetting::setValue('footer_email', $tenant->email, $tenant->id);
    }

    private function uniqueTenantSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'tailor-shop';
        $slug = $base;
        $i = 2;

        while (Tenant::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
