@extends('layouts.master')

@section('title', 'Dynamic Home & Shop Settings')
@section('page_title', 'Dynamic Home & Shop Settings')
@section('page_subtitle', 'Customize home page content globally or per shop branch')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    @if(session('success'))
        <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">{{ session('success') }}</div>
    @endif

    <!-- Branch Scope Selector -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="font-semibold text-gray-800">Editing Scope</h2>
            <p class="text-xs text-gray-500">Edit global defaults or override content for a specific shop branch.</p>
        </div>
        <form method="GET" action="{{ route('settings.shop.edit') }}" class="flex items-center gap-2">
            <select name="branch_id" onchange="this.form.submit()" class="rounded-lg border-gray-300 text-sm">
                @if(auth()->user()->isMasterAdmin())
                    <option value="">Global (All Shops Default)</option>
                @endif
                @foreach($branches as $b)
                    <option value="{{ $b->id }}" {{ (string)$selectedBranchId === (string)$b->id ? 'selected' : '' }}>{{ $b->name }} ({{ $b->city }}){{ auth()->user()->isMasterAdmin() && $b->tenant ? ' — ' . $b->tenant->name : '' }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <form action="{{ route('settings.shop.update') }}" method="POST" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-6">
        @csrf
        <input type="hidden" name="branch_id" value="{{ $selectedBranchId }}">

        <div>
            <h3 class="text-lg font-bold text-gray-800 mb-3 border-b pb-2">Online Shop Identity &amp; Delivery</h3>
            <p class="text-xs text-gray-500 mb-4">These settings belong to the selected shop only. The shop link is <span class="font-semibold text-amber-700">{{ $selectedBranch?->tenant ? '/shop/' . $selectedBranch->tenant->slug : '/ecommerce' }}</span>.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Shop / Branch Name</label>
                    <input type="text" name="branch_name" value="{{ old('branch_name', $selectedBranch?->name ?? '') }}" placeholder="e.g. Main Branch" class="w-full rounded-lg border-gray-300 text-sm" {{ $selectedBranch ? '' : 'disabled' }}>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Delivery Fee (Rs)</label>
                    <input type="number" name="delivery_fee" step="0.01" min="0" value="{{ old('delivery_fee', $settings['delivery_fee'] ?? 0) }}" class="w-full rounded-lg border-gray-300 text-sm">
                    <p class="text-xs text-gray-500 mt-1">Added to every online order from this shop. Use 0 for free delivery.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Logo Text — Brand Name</label>
                    <input type="text" name="brand_name" value="{{ old('brand_name', $settings['brand_name'] ?? '') }}" placeholder="e.g. Al-Noor" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Logo Text — Accent Word</label>
                    <input type="text" name="brand_accent" value="{{ old('brand_accent', $settings['brand_accent'] ?? '') }}" placeholder="e.g. Tailor" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
            </div>
        </div>

        <div>
            <h3 class="text-lg font-bold text-gray-800 mb-3 border-b pb-2">Hero Section</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Hero Badge</label>
                    <input type="text" name="hero_badge" value="{{ $settings['hero_badge'] }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Hero Title</label>
                    <input type="text" name="hero_title" value="{{ $settings['hero_title'] }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Primary CTA Button Text</label>
                    <input type="text" name="hero_cta_text" value="{{ $settings['hero_cta_text'] }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Secondary CTA Button Text</label>
                    <input type="text" name="hero_secondary_cta_text" value="{{ $settings['hero_secondary_cta_text'] }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
            </div>
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Hero Subtitle</label>
                <textarea name="hero_subtitle" rows="2" class="w-full rounded-lg border-gray-300 text-sm">{{ $settings['hero_subtitle'] }}</textarea>
            </div>
        </div>

        <div>
            <h3 class="text-lg font-bold text-gray-800 mb-3 border-b pb-2">Home Sections & Footer</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Featured Section Title</label>
                    <input type="text" name="featured_section_title" value="{{ $settings['featured_section_title'] }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Featured Section Subtitle</label>
                    <input type="text" name="featured_section_subtitle" value="{{ $settings['featured_section_subtitle'] }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Services Section Title</label>
                    <input type="text" name="services_section_title" value="{{ $settings['services_section_title'] }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Branches Section Title</label>
                    <input type="text" name="branches_section_title" value="{{ $settings['branches_section_title'] }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
            </div>
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Branches Section Subtitle</label>
                <input type="text" name="branches_section_subtitle" value="{{ $settings['branches_section_subtitle'] }}" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Footer About Text</label>
                <textarea name="footer_about" rows="2" class="w-full rounded-lg border-gray-300 text-sm">{{ $settings['footer_about'] }}</textarea>
            </div>
        </div>

        <div>
            <h3 class="text-lg font-bold text-gray-800 mb-3 border-b pb-2">Customer Notifications (WhatsApp &amp; Email)</h3>
            <p class="text-xs text-gray-500 mb-4">Without API keys, staff send messages through ready-made WhatsApp links (order ready, delivered, payment received). Add Meta WhatsApp Cloud API keys to send automatically.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Shop WhatsApp Number</label>
                    <input type="text" name="whatsapp_number" value="{{ $settings['whatsapp_number'] ?? '' }}" placeholder="0300 1234567" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">WhatsApp Phone Number ID (Meta API)</label>
                    <input type="text" name="whatsapp_phone_number_id" value="{{ $settings['whatsapp_phone_number_id'] ?? '' }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">WhatsApp API Token (Meta Cloud API)</label>
                    <input type="password" name="whatsapp_api_token" value="{{ $settings['whatsapp_api_token'] ?? '' }}" autocomplete="off" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="notify_email_enabled" value="1" {{ ($settings['notify_email_enabled'] ?? true) ? 'checked' : '' }} class="rounded border-gray-300">
                    Send email notifications (order ready / delivered / payment)
                </label>
            </div>
        </div>

        <div>
            <h3 class="text-lg font-bold text-gray-800 mb-3 border-b pb-2">Services Cards (3 Highlights)</h3>
            <div class="space-y-3">
                @for($i = 0; $i < 3; $i++)
                    @php $srv = $servicesItems[$i] ?? ['icon' => 'fa-cut', 'title' => '', 'description' => '']; @endphp
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 p-3 bg-gray-50 rounded-lg">
                        <div class="md:col-span-3">
                            <label class="block text-xs text-gray-500 mb-1">FontAwesome Icon</label>
                            <input type="text" name="services[{{ $i }}][icon]" value="{{ $srv['icon'] ?? 'fa-star' }}" class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                        <div class="md:col-span-4">
                            <label class="block text-xs text-gray-500 mb-1">Title</label>
                            <input type="text" name="services[{{ $i }}][title]" value="{{ $srv['title'] ?? '' }}" class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                        <div class="md:col-span-5">
                            <label class="block text-xs text-gray-500 mb-1">Description</label>
                            <input type="text" name="services[{{ $i }}][description]" value="{{ $srv['description'] ?? '' }}" class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                    </div>
                @endfor
            </div>
        </div>

        <div class="flex justify-end pt-4 border-t">
            <button type="submit" class="px-6 py-2.5 bg-amber-600 text-white rounded-lg text-sm font-semibold hover:bg-amber-700">
                <i class="fas fa-save mr-1.5"></i> Save Dynamic Settings
            </button>
        </div>
    </form>
</div>
@endsection
