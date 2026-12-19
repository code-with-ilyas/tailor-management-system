<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\ShopSetting;
use App\Services\BranchContext;
use Illuminate\Http\Request;

class ShopSettingController extends Controller
{
    public function edit(Request $request)
    {
        $branches = BranchContext::allActive();
        $selectedBranchId = $request->query('branch_id');

        $keys = [
            'hero_badge',
            'hero_title',
            'hero_subtitle',
            'hero_cta_text',
            'hero_secondary_cta_text',
            'featured_section_title',
            'featured_section_subtitle',
            'services_section_title',
            'branches_section_title',
            'branches_section_subtitle',
            'footer_about',
            'whatsapp_number',
            'whatsapp_api_token',
            'whatsapp_phone_number_id',
            'notify_email_enabled',
        ];

        $settings = [];
        foreach ($keys as $key) {
            $settings[$key] = ShopSetting::getValue($key, '', $selectedBranchId ? (int) $selectedBranchId : null);
        }
        // Email notifications default ON unless explicitly disabled.
        $settings['notify_email_enabled'] = (string) ShopSetting::getValue('notify_email_enabled', '1', $selectedBranchId ? (int) $selectedBranchId : null) !== '0'
            && ShopSetting::getValue('notify_email_enabled', '1', $selectedBranchId ? (int) $selectedBranchId : null) !== false;

        $servicesItems = ShopSetting::getValue('services_items', [], $selectedBranchId ? (int) $selectedBranchId : null);

        return view('settings.shop', compact('branches', 'selectedBranchId', 'settings', 'servicesItems'));
    }

    public function update(Request $request)
    {
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;

        $textFields = [
            'hero_badge' => 'hero',
            'hero_title' => 'hero',
            'hero_subtitle' => 'hero',
            'hero_cta_text' => 'hero',
            'hero_secondary_cta_text' => 'hero',
            'featured_section_title' => 'home',
            'featured_section_subtitle' => 'home',
            'services_section_title' => 'home',
            'branches_section_title' => 'home',
            'branches_section_subtitle' => 'home',
            'footer_about' => 'general',
            'whatsapp_number' => 'notifications',
            'whatsapp_api_token' => 'notifications',
            'whatsapp_phone_number_id' => 'notifications',
        ];

        foreach ($textFields as $key => $group) {
            if ($request->has($key)) {
                ShopSetting::setValue($key, $request->input($key), $branchId, $group, 'text');
            }
        }

        if ($request->has('services')) {
            $services = collect($request->input('services', []))
                ->filter(fn ($item) => !empty($item['title']))
                ->values()
                ->all();
            ShopSetting::setValue('services_items', $services, $branchId, 'home', 'json');
        }

        ShopSetting::setValue('notify_email_enabled', $request->boolean('notify_email_enabled') ? '1' : '0', $branchId, 'notifications', 'boolean');
        \App\Models\ActivityLog::record('update', 'settings', 'Shop settings updated.');

        return back()->with('success', 'Dynamic home & shop settings updated successfully.');
    }
}
