<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\ShopSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class BranchContext
{
    protected static ?Branch $cachedActiveBranch = null;

    /**
     * Ensure at least one default main branch and default home settings exist.
     */
    public static function ensureDefaults(): void
    {
        if (!Schema::hasTable('branches')) {
            return;
        }

        if (Branch::withoutGlobalScopes()->count() === 0) {
            Branch::create([
                'name' => 'Bespoke Tailor',
                'slug' => 'main-branch',
                'code' => 'MAIN',
                'tagline' => 'Master Craftsmanship & Bespoke Tailoring',
                'description' => 'Precision-cut suits, sherwanis, and custom garments tailored to your exact measurements.',
                'phone' => '+92 300 0000000',
                'whatsapp' => '+92 300 0000000',
                'email' => 'info@tailorshop.com',
                'address' => 'Main Boulevard, Saddar',
                'city' => 'Lahore',
                'country' => 'Pakistan',
                'currency' => 'PKR',
                'currency_symbol' => 'Rs',
                'opening_hours' => 'Mon - Sat: 10:00 AM - 9:00 PM',
                'is_main' => true,
                'is_active' => true,
                'display_order' => 1,
            ]);
        }

        if (Schema::hasTable('shop_settings') && ShopSetting::withoutGlobalScopes()->count() === 0) {
            $defaults = [
                ['key' => 'hero_badge', 'value' => 'Bespoke Tailoring & Stitching Studio', 'group' => 'hero', 'type' => 'text'],
                ['key' => 'hero_title', 'value' => 'Tailored to Perfection, Crafted for You', 'group' => 'hero', 'type' => 'text'],
                ['key' => 'hero_subtitle', 'value' => 'Experience luxury custom tailoring, master cutting, and real-time order tracking across all our branches.', 'group' => 'hero', 'type' => 'textarea'],
                ['key' => 'hero_cta_text', 'value' => 'Explore Designs', 'group' => 'hero', 'type' => 'text'],
                ['key' => 'hero_secondary_cta_text', 'value' => 'Track Your Order', 'group' => 'hero', 'type' => 'text'],
                ['key' => 'featured_section_title', 'value' => 'Signature Collections', 'group' => 'home', 'type' => 'text'],
                ['key' => 'featured_section_subtitle', 'value' => 'Handcrafted designs tailored to your exact measurements and personal style.', 'group' => 'home', 'type' => 'text'],
                ['key' => 'services_section_title', 'value' => 'Why Choose Our Atelier', 'group' => 'home', 'type' => 'text'],
                ['key' => 'services_items', 'value' => json_encode([
                    ['icon' => 'fa-cut', 'title' => 'Master Cutting', 'description' => 'Every garment is individually drafted and cut by experienced master cutters.'],
                    ['icon' => 'fa-ruler-combined', 'title' => 'Saved Measurements', 'description' => 'Your exact measurements are securely stored for effortless repeat orders.'],
                    ['icon' => 'fa-clock', 'title' => 'Live Stage Tracking', 'description' => 'Track your suit from cutting to stitching, quality check, and ready status.'],
                ]), 'group' => 'home', 'type' => 'json'],
                ['key' => 'branches_section_title', 'value' => 'Our Shop Locations', 'group' => 'home', 'type' => 'text'],
                ['key' => 'branches_section_subtitle', 'value' => 'Visit any of our branches or switch shop to view local catalog & contact details.', 'group' => 'home', 'type' => 'text'],
                ['key' => 'footer_about', 'value' => 'Luxury bespoke tailoring combining traditional craftsmanship with modern precision and multi-branch convenience.', 'group' => 'general', 'type' => 'textarea'],
            ];

            foreach ($defaults as $item) {
                ShopSetting::setValue($item['key'], $item['value'], null, $item['group'], $item['type']);
            }
        }
    }

    /**
     * Get all active branches.
     */
    public static function allActive(): Collection
    {
        if (!Schema::hasTable('branches')) {
            return collect();
        }

        static::ensureDefaults();

        return Branch::active()->get();
    }

    /**
     * Resolve the currently active branch for the request/session.
     */
    public static function active(): ?Branch
    {
        if (static::$cachedActiveBranch !== null) {
            // Never trust a stale cache (long-running workers / tests):
            // the branch must still exist and belong to the current tenant.
            $user = auth()->user();
            $cached = static::$cachedActiveBranch;
            $valid = Branch::withoutGlobalScopes()->whereKey($cached->id)->exists()
                && (!$user?->tenant_id || (int) $cached->tenant_id === (int) $user->tenant_id || $user->isMasterAdmin());
            if ($valid) {
                return $cached;
            }
            static::$cachedActiveBranch = null;
        }

        if (!Schema::hasTable('branches')) {
            return null;
        }

        static::ensureDefaults();

        $user = auth()->user();
        $branchId = session('active_branch_id');

        if ($user && $user->branch_id && !$user->isAdmin()) {
            $branchId = $user->branch_id;
        }

        // Branch queries are tenant-scoped by Branch's global scope for
        // logged-in tenant users, so a foreign branch id simply won't resolve.
        $branch = $branchId
            ? Branch::where('id', $branchId)->where('is_active', true)->first()
            : null;

        if (!$branch && $user && !$user->isMasterAdmin() && $user->branch_id) {
            $branch = Branch::where('id', $user->branch_id)->where('is_active', true)->first();
        }

        if (!$branch) {
            $branch = Branch::where('is_main', true)->where('is_active', true)->first()
                ?? Branch::where('is_active', true)->orderBy('display_order')->first();
        }

        static::$cachedActiveBranch = $branch;

        return $branch;
    }

    public static function setActive(Branch $branch): void
    {
        session(['active_branch_id' => $branch->id]);
        static::$cachedActiveBranch = $branch;
    }

    public static function setResolvedBranch(?Branch $branch): void
    {
        static::$cachedActiveBranch = $branch;
        if ($branch) {
            session(['active_branch_id' => $branch->id]);
        }
    }

    public static function resetCache(): void
    {
        static::$cachedActiveBranch = null;
    }

    /**
     * Get a setting for the active branch with global fallback.
     */
    public static function setting(string $key, $default = null)
    {
        if (!Schema::hasTable('shop_settings')) {
            return $default;
        }

        $active = static::active();

        return ShopSetting::getValue($key, $default, $active?->id);
    }
}
