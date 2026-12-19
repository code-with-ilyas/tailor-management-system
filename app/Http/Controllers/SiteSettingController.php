<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SiteSettingController extends Controller
{
    public function index(Request $request)
    {
        $tenants = Tenant::withCount('branches')->orderBy('name')->get();
        $selectedTenantId = $request->filled('tenant_id') ? (int) $request->query('tenant_id') : null;
        $selectedTenant = $selectedTenantId ? $tenants->firstWhere('id', $selectedTenantId) : null;

        $site = TenantContext::allFor($selectedTenantId);

        return view('admin.settings.index', compact('tenants', 'selectedTenantId', 'selectedTenant', 'site'));
    }

    public function update(Request $request)
    {
        // Real file-type checks on every upload + sane length limits on text.
        $imageRule = 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096';
        $request->validate([
            'brand_logo' => $imageRule,
            'hero_image' => $imageRule,
            'sidebar_card_image' => $imageRule,
            'showcase_cards.*.image' => $imageRule,
            'custom_sections.*.new_images.*' => $imageRule,
            'brand_name' => 'nullable|string|max:120',
            'brand_accent' => 'nullable|string|max:120',
            'brand_tagline' => 'nullable|string|max:255',
            'hero_badge' => 'nullable|string|max:120',
            'hero_headline' => 'nullable|string|max:255',
            'hero_subtitle' => 'nullable|string|max:500',
            'footer_email' => 'nullable|email|max:255',
            'platform_whatsapp_number' => 'nullable|string|max:30',
            'showcase_cards.*.badge' => 'nullable|string|max:80',
            'showcase_cards.*.title' => 'nullable|string|max:160',
            'showcase_cards.*.description' => 'nullable|string|max:500',
            'plans_cards.*.name' => 'nullable|string|max:80',
            'plans_cards.*.price' => 'nullable|string|max:40',
            'plans_cards.*.period' => 'nullable|string|max:40',
            'custom_sections.*.title' => 'nullable|string|max:160',
            'custom_sections.*.nav_label' => 'nullable|string|max:80',
            'custom_sections.*.description' => 'nullable|string|max:1000',
            'custom_sections.*.cta_url' => 'nullable|string|max:500',
        ]);

        $tenantId = $request->filled('tenant_id') ? (int) $request->input('tenant_id') : null;
        $uploadDir = public_path('uploads/branding');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $textKeys = [
            'brand_name', 'brand_accent', 'brand_tagline',
            'hero_badge', 'hero_headline', 'hero_subtitle',
            'stat_1_value', 'stat_1_label', 'stat_2_value', 'stat_2_label', 'stat_3_value', 'stat_3_label',
            'floating_card_1_title', 'floating_card_1_value', 'floating_card_2_title', 'floating_card_2_value',
            'showcase_heading', 'showcase_subheading',
            'plans_heading', 'plans_subheading',
            'sidebar_card_title', 'sidebar_card_highlight', 'sidebar_card_subtitle',
            'footer_title', 'footer_description', 'footer_email',
            'platform_whatsapp_number',
        ];

        foreach ($textKeys as $key) {
            if ($request->has($key)) {
                SiteSetting::setValue($key, $request->input($key), $tenantId);
            }
        }

        if ($tenantId === null && $request->has('shop_registration_auto_approve')) {
            SiteSetting::setValue(
                'shop_registration_auto_approve',
                $request->boolean('shop_registration_auto_approve') ? '1' : '0',
                null
            );
        }

        // Single image uploads (with reset support)
        foreach (['brand_logo', 'hero_image', 'sidebar_card_image'] as $imgKey) {
            if ($request->boolean("reset_{$imgKey}")) {
                SiteSetting::setValue($imgKey, '', $tenantId);
            } elseif ($request->hasFile($imgKey)) {
                $file = $request->file($imgKey);
                // Extension comes from the validated MIME type, never the client filename.
                $filename = $imgKey . '_' . ($tenantId ?? 'global') . '_' . time() . '.' . $file->extension();
                $file->move($uploadDir, $filename);
                SiteSetting::setValue($imgKey, $filename, $tenantId);
            }
        }

        // Showcase Cards
        if ($request->has('showcase_cards')) {
            $cards = [];
            foreach ($request->input('showcase_cards', []) as $idx => $card) {
                $image = $card['existing_image'] ?? '';
                if ($request->hasFile("showcase_cards.{$idx}.image")) {
                    $file = $request->file("showcase_cards.{$idx}.image");
                    $image = 'showcase_' . $idx . '_' . ($tenantId ?? 'global') . '_' . time() . '.' . $file->extension();
                    $file->move($uploadDir, $image);
                }
                $cards[] = [
                    'badge' => $card['badge'] ?? '',
                    'title' => $card['title'] ?? '',
                    'description' => $card['description'] ?? '',
                    'image' => $image,
                ];
            }
            SiteSetting::setValue('showcase_cards', $cards, $tenantId);
        }

        // Plans Cards
        if ($request->has('plans_cards')) {
            $plans = [];
            foreach ($request->input('plans_cards', []) as $plan) {
                $features = array_values(array_filter(array_map('trim', explode("\n", $plan['features_text'] ?? ''))));
                $plans[] = [
                    'name' => $plan['name'] ?? '',
                    'price' => $plan['price'] ?? '',
                    'period' => $plan['period'] ?? '',
                    'features' => $features,
                ];
            }
            SiteSetting::setValue('plans_cards', $plans, $tenantId);
        }

        // Unlimited Custom Dynamic Sections
        $customSections = [];
        foreach ($request->input('custom_sections', []) as $idx => $sec) {
            if (empty($sec['title']) && empty($sec['nav_label'])) {
                continue;
            }
            $images = $sec['existing_images'] ?? [];
            $removeImages = $sec['remove_images'] ?? [];
            $images = array_values(array_diff($images, $removeImages));

            if ($request->hasFile("custom_sections.{$idx}.new_images")) {
                foreach ($request->file("custom_sections.{$idx}.new_images") as $imgIdx => $file) {
                    $fname = 'section_' . $idx . '_' . $imgIdx . '_' . time() . '.' . $file->extension();
                    $file->move($uploadDir, $fname);
                    $images[] = $fname;
                }
            }

            $navLabel = $sec['nav_label'] ?: ($sec['title'] ?? 'Section');
            $customSections[] = [
                'nav_label' => $navLabel,
                'slug' => Str::slug($navLabel),
                'badge' => $sec['badge'] ?? '',
                'title' => $sec['title'] ?? '',
                'description' => $sec['description'] ?? '',
                'cta_text' => $sec['cta_text'] ?? '',
                'cta_url' => $sec['cta_url'] ?? '',
                'images' => $images,
            ];
        }
        SiteSetting::setValue('custom_sections', $customSections, $tenantId);

        return back()->with('success', 'All per-client branding & home page settings saved successfully!');
    }
}
