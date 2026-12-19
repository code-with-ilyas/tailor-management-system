<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\ShopSetting;
use App\Models\SiteSetting;
use App\Services\BranchContext;
use Illuminate\Http\Request;

class ShopSettingController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $branches = $this->availableBranches($user);
        $selectedBranch = $this->resolveBranch($request, $user, $branches, false);
        $selectedBranchId = $selectedBranch?->id;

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
            'delivery_fee',
        ];

        $settings = [];
        foreach ($keys as $key) {
            $settings[$key] = $this->settingValue($key, $selectedBranch);
        }
        $settings['notify_email_enabled'] = (string) $this->settingValue('notify_email_enabled', $selectedBranch, '1') !== '0'
            && $this->settingValue('notify_email_enabled', $selectedBranch, '1') !== false;
        $settings['delivery_fee'] = $settings['delivery_fee'] === '' ? '0' : $settings['delivery_fee'];
        $settings['whatsapp_number'] = $settings['whatsapp_number'] ?: ($selectedBranch?->whatsapp ?: $selectedBranch?->phone ?: '');

        $tenantId = $selectedBranch?->tenant_id;
        $settings['brand_name'] = SiteSetting::getValue('brand_name', $selectedBranch?->tenant?->name ?? 'Bespoke', $tenantId);
        $settings['brand_accent'] = SiteSetting::getValue('brand_accent', 'Tailor', $tenantId);

        $servicesItems = $this->settingValue('services_items', $selectedBranch, []);
        if (is_string($servicesItems)) {
            $servicesItems = json_decode($servicesItems, true) ?: [];
        }

        return view('settings.shop', compact('branches', 'selectedBranch', 'selectedBranchId', 'settings', 'servicesItems'));
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $branches = $this->availableBranches($user);
        $branch = $this->resolveBranch($request, $user, $branches, true);
        $branchId = $branch?->id;

        $validated = $request->validate([
            'branch_name' => 'nullable|string|max:255',
            'brand_name' => 'nullable|string|max:100',
            'brand_accent' => 'nullable|string|max:100',
            'delivery_fee' => 'nullable|numeric|min:0|max:100000',
            'whatsapp_number' => 'nullable|string|max:50',
        ]);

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
            'delivery_fee' => 'storefront',
        ];

        foreach ($textFields as $key => $group) {
            if ($request->has($key)) {
                $value = $key === 'delivery_fee'
                    ? \App\Support\Money::fromPaisa(\App\Support\Money::toPaisa($validated['delivery_fee'] ?? 0))
                    : $request->input($key);
                $this->setSettingValue($key, $value, $branch, $group);
            }
        }

        if ($branch && !empty($validated['branch_name'])) {
            $branch->update(['name' => trim($validated['branch_name'])]);
        }
        if ($branch && array_key_exists('whatsapp_number', $validated)) {
            $branch->update(['whatsapp' => $validated['whatsapp_number']]);
        }

        $tenantId = $branch?->tenant_id;
        if ($request->has('brand_name')) {
            SiteSetting::setValue('brand_name', trim((string) $validated['brand_name']), $tenantId);
        }
        if ($request->has('brand_accent')) {
            SiteSetting::setValue('brand_accent', trim((string) $validated['brand_accent']), $tenantId);
        }

        if ($request->has('services')) {
            $services = collect($request->input('services', []))
                ->filter(fn ($item) => !empty($item['title']))
                ->values()
                ->all();
            $this->setSettingValue('services_items', $services, $branch, 'home', 'json');
        }

        $this->setSettingValue('notify_email_enabled', $request->boolean('notify_email_enabled') ? '1' : '0', $branch, 'notifications', 'boolean');
        \App\Models\ActivityLog::record('update', 'settings', 'Shop settings updated' . ($branch ? " for {$branch->name}." : '.'));

        return back()->with('success', 'Shop settings updated successfully.');
    }

    private function availableBranches($user)
    {
        $query = Branch::withoutGlobalScopes()
            ->with('tenant')
            ->where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('id');

        if (!$user->isMasterAdmin()) {
            $query->where('tenant_id', $user->tenant_id);
        }

        return $query->get();
    }

    private function resolveBranch(Request $request, $user, $branches, bool $forUpdate): ?Branch
    {
        $branchId = $forUpdate ? $request->input('branch_id') : $request->query('branch_id');

        if ($branchId !== null && $branchId !== '') {
            $branch = $branches->firstWhere('id', (int) $branchId);
            abort_unless($branch, 404);

            return $branch;
        }

        if ($user->isMasterAdmin()) {
            return null;
        }

        $active = BranchContext::active();
        if ($active && $branches->contains('id', $active->id)) {
            return $branches->firstWhere('id', $active->id);
        }

        return $branches->first();
    }

    private function settingValue(string $key, ?Branch $branch, $default = '')
    {
        $query = ShopSetting::withoutGlobalScopes()->where('key', $key);

        if ($branch) {
            $value = (clone $query)
                ->where('tenant_id', $branch->tenant_id)
                ->where('branch_id', $branch->id)
                ->value('value');
            if ($value !== null && $value !== '') {
                return $this->decodeSetting($key, $value);
            }

            $mainBranch = Branch::withoutGlobalScopes()
                ->where('tenant_id', $branch->tenant_id)
                ->where('is_active', true)
                ->orderByDesc('is_main')
                ->orderBy('id')
                ->first();
            if ($mainBranch && $mainBranch->id !== $branch->id) {
                $value = (clone $query)
                    ->where('tenant_id', $branch->tenant_id)
                    ->where('branch_id', $mainBranch->id)
                    ->value('value');
                if ($value !== null && $value !== '') {
                    return $this->decodeSetting($key, $value);
                }
            }
        }

        $global = $query->whereNull('branch_id')->value('value');

        return ($global !== null && $global !== '') ? $this->decodeSetting($key, $global) : $default;
    }

    private function decodeSetting(string $key, $value)
    {
        if ($key === 'services_items' && is_string($value)) {
            return json_decode($value, true) ?: [];
        }

        return $value;
    }

    private function setSettingValue(string $key, $value, ?Branch $branch, string $group, string $type = 'text'): void
    {
        $stored = is_array($value) ? json_encode($value) : $value;

        ShopSetting::withoutGlobalScopes()->updateOrCreate(
            [
                'tenant_id' => $branch?->tenant_id,
                'branch_id' => $branch?->id,
                'key' => $key,
            ],
            [
                'value' => $stored,
                'group' => $group,
                'type' => $type,
            ]
        );

        ShopSetting::forgetCache($branch?->id, $branch?->tenant_id);
    }
}
