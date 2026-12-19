<?php

namespace App\Services;

use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Support\SchemaCache;
use Illuminate\Support\Facades\DB;

class TenantContext
{
    protected static ?Tenant $cachedTenant = null;

    /** PDO object id the defaults were last ensured for (test DBs swap PDOs). */
    protected static ?int $defaultsEnsuredForPdo = null;

    public static function defaults(): array
    {
        return [
            'brand_name' => 'Bespoke',
            'brand_accent' => 'Tailor',
            'brand_tagline' => 'Master Craftsmanship & Multi-Shop Tailoring Suite',
            'brand_logo' => '',
            'hero_badge' => 'Bespoke Tailoring & Stitching Studio',
            'hero_headline' => 'Tailored to Perfection, Crafted for You',
            'hero_subtitle' => 'Precision cutting, saved measurements, real-time order tracking, and multi-branch control in one luxury platform.',
            'hero_image' => '',
            'stat_1_value' => '15+',
            'stat_1_label' => 'Years Craft',
            'stat_2_value' => '100%',
            'stat_2_label' => 'Custom Fit',
            'stat_3_value' => '24/7',
            'stat_3_label' => 'Live Tracking',
            'floating_card_1_title' => 'Master Cutting',
            'floating_card_1_value' => 'Precision Patterning',
            'floating_card_2_title' => 'Order Status',
            'floating_card_2_value' => 'Real-Time Updates',
            'showcase_heading' => 'Crafted Garment Collections',
            'showcase_subheading' => 'Explore our signature bespoke silhouettes and tailoring excellence.',
            'showcase_cards' => json_encode([
                ['badge' => 'Signature', 'title' => 'Three-Piece Bespoke Suit', 'description' => 'Hand-canvassed structure with custom lapel & lining.', 'image' => ''],
                ['badge' => 'Heritage', 'title' => 'Royal Sherwani & Waistcoat', 'description' => 'Artisanal embroidery and tailored collar precision.', 'image' => ''],
                ['badge' => 'Classic', 'title' => 'Shalwar Kameez Atelier', 'description' => 'Crisp collar, hidden cuffs, and custom pocket styling.', 'image' => ''],
            ]),
            'plans_heading' => 'Tailoring Packages & Plans',
            'plans_subheading' => 'Transparent pricing for single orders and corporate accounts.',
            'plans_cards' => json_encode([
                ['name' => 'Standard Bespoke', 'price' => 'Rs 4,500', 'period' => 'per suit', 'features' => ['Exact Measurements Saved', 'Standard 7-Day Delivery', 'Quality Check Included']],
                ['name' => 'Express Atelier', 'price' => 'Rs 6,500', 'period' => 'per suit', 'features' => ['Priority 48-Hour Cutting', 'Dedicated Master Tailor', 'WhatsApp Stage Alerts']],
                ['name' => 'Royal Wedding', 'price' => 'Rs 18,000', 'period' => 'per ensemble', 'features' => ['Sherwani + Waistcoat Set', 'Custom Gold Buttons & Trim', 'Multiple Trial Fittings']],
            ]),
            'sidebar_card_image' => '',
            'sidebar_card_title' => 'Bespoke Atelier',
            'sidebar_card_highlight' => 'Rs Ready',
            'sidebar_card_subtitle' => 'Multi-Shop Control',
            'footer_title' => 'Bespoke Tailor',
            'footer_description' => 'Luxury bespoke tailoring combining traditional craftsmanship with modern multi-branch precision.',
            'footer_email' => 'support@bespoketailor.com',
            'custom_sections' => json_encode([]),
        ];
    }

    public static function ensureDefaults(): void
    {
        if (!SchemaCache::hasTable('site_settings')) {
            return;
        }

        $pdoId = spl_object_id(DB::connection()->getPdo());
        if (static::$defaultsEnsuredForPdo === $pdoId) {
            return;
        }
        static::$defaultsEnsuredForPdo = $pdoId;

        // One bulk insert for any missing platform defaults instead of
        // an updateOrCreate (SELECT + INSERT) per key on first hit.
        $existing = SiteSetting::globalMap();
        $missing = array_diff_key(static::defaults(), $existing);
        if ($missing === []) {
            return;
        }

        $now = now();
        SiteSetting::insert(collect($missing)->map(fn ($value, $key) => [
            'tenant_id' => null,
            'key' => $key,
            'value' => $value,
            'created_at' => $now,
            'updated_at' => $now,
        ])->values()->all());
        SiteSetting::forgetCache(null);
    }

    public static function active(): ?Tenant
    {
        if (static::$cachedTenant !== null) {
            $user = auth()->user();
            $valid = Tenant::whereKey(static::$cachedTenant->id)->exists()
                && (!$user?->tenant_id || (int) static::$cachedTenant->id === (int) $user->tenant_id);
            if ($valid) {
                return static::$cachedTenant;
            }
            static::$cachedTenant = null;
        }

        if (!SchemaCache::hasTable('tenants')) {
            return null;
        }

        if (auth()->check() && auth()->user()->tenant_id) {
            static::$cachedTenant = Tenant::find(auth()->user()->tenant_id);
            return static::$cachedTenant;
        }

        $slug = session('active_tenant_slug');
        if ($slug) {
            static::$cachedTenant = Tenant::where('slug', $slug)->first();
            return static::$cachedTenant;
        }

        return null;
    }

    public static function setActiveBySlug(?string $slug): void
    {
        if (!$slug) {
            session()->forget('active_tenant_slug');
            static::$cachedTenant = null;
            return;
        }

        $tenant = Tenant::where('slug', $slug)->first();
        if ($tenant) {
            session(['active_tenant_slug' => $tenant->slug]);
            static::$cachedTenant = $tenant;
        }
    }

    public static function setResolvedTenant(?Tenant $tenant): void
    {
        static::$cachedTenant = $tenant;
        if ($tenant) {
            session(['active_tenant_slug' => $tenant->slug]);
        }
    }

    public static function resetCache(): void
    {
        static::$cachedTenant = null;
    }

    public static function get(string $key, $default = null, ?int $tenantId = null)
    {
        if (!SchemaCache::hasTable('site_settings')) {
            return $default;
        }

        static::ensureDefaults();
        $resolvedTenantId = $tenantId ?? static::active()?->id;

        return SiteSetting::getValue($key, static::defaults()[$key] ?? $default, $resolvedTenantId);
    }

    public static function allFor(?int $tenantId = null): array
    {
        if (!SchemaCache::hasTable('site_settings')) {
            return static::defaults();
        }

        static::ensureDefaults();
        $resolvedTenantId = $tenantId ?? static::active()?->id;

        $globals = SiteSetting::globalMap();
        $overrides = $resolvedTenantId
            ? SiteSetting::tenantMap((int) $resolvedTenantId)
            : [];

        $merged = array_merge(static::defaults(), $globals, array_filter($overrides, fn ($v) => $v !== null && $v !== ''));

        foreach (['showcase_cards', 'plans_cards', 'custom_sections'] as $jsonKey) {
            $merged[$jsonKey . '_decoded'] = json_decode($merged[$jsonKey] ?? '[]', true) ?: [];
        }

        return $merged;
    }
}
