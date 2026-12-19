@extends('layouts.master')

@section('title', 'Per-Client Branding CMS - Master Admin')
@section('page_title', 'Home Page & Branding CMS')
@section('page_subtitle', 'Configure Global Defaults or override branding per Client Tenant')

@section('content')
<div class="space-y-6">

    <!-- Top Header Bar with Single Save All Settings Button -->
    <div class="bg-[#141418] text-white rounded-2xl p-5 border border-amber-500/20 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex-1">
            <label class="block text-[10px] font-bold uppercase tracking-widest text-amber-400 mb-1.5">Select Account / Client</label>
            <form method="GET" action="{{ route('admin.settings.index') }}" class="flex flex-wrap items-center gap-3">
                <select name="tenant_id" onchange="this.form.submit()" class="px-4 py-2.5 rounded-xl bg-white/10 border border-amber-500/30 text-white text-sm min-w-[300px]">
                    <option value="" class="text-gray-900">Global Default (All Unbranded Visitors)</option>
                    @foreach($tenants as $t)
                        <option value="{{ $t->id }}" class="text-gray-900" {{ $selectedTenantId === $t->id ? 'selected' : '' }}>
                            {{ $t->name }} — {{ $t->owner_name }} ({{ $t->email }}) | {{ ucfirst($t->shop_mode) }} • {{ $t->branches_count }}/{{ $t->branch_limit ?? '∞' }} • {{ ucfirst($t->status) }}
                        </option>
                    @endforeach
                </select>
                @if($selectedTenant)
                    <a href="{{ url('/?client=' . $selectedTenant->slug) }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-white/10 text-amber-300 text-xs font-semibold hover:bg-white/20">
                        <i class="fas fa-external-link-alt mr-1"></i> /?client={{ $selectedTenant->slug }}
                    </a>
                @endif
            </form>
        </div>

        <button type="submit" form="siteSettingsForm" class="px-6 py-3 rounded-xl bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-bold text-sm hover:from-amber-400 hover:to-amber-500 shadow-lg shrink-0">
            <i class="fas fa-save mr-1.5"></i> Save All Settings
        </button>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif

    <!-- 4 Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm">
            <p class="text-xs text-gray-500">Editing Scope</p>
            <p class="text-base font-bold text-gray-900 mt-1">{{ $selectedTenant ? $selectedTenant->name : 'Global Default' }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm">
            <p class="text-xs text-gray-500">Shop Mode</p>
            <p class="text-base font-bold text-amber-600 mt-1">{{ $selectedTenant ? ucfirst($selectedTenant->shop_mode) . ' Shop' : 'System-Wide' }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm">
            <p class="text-xs text-gray-500">Branches / Limit</p>
            <p class="text-base font-bold text-gray-900 mt-1">{{ $selectedTenant ? ($selectedTenant->branches_count . ' / ' . ($selectedTenant->branch_limit ?? 'Unlimited')) : 'All' }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm">
            <p class="text-xs text-gray-500">Status</p>
            <p class="text-base font-bold {{ $selectedTenant && $selectedTenant->status === 'suspended' ? 'text-red-600' : 'text-emerald-600' }} mt-1">
                {{ $selectedTenant ? ucfirst($selectedTenant->status) : 'Active' }}
            </p>
        </div>
    </div>

    <!-- Main Form (Submitted via Top Header Save All Settings Button) -->
    <form id="siteSettingsForm" action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        <input type="hidden" name="tenant_id" value="{{ $selectedTenantId }}">

        @if(!$selectedTenantId)
        <div class="bg-[#141418] text-white rounded-2xl border border-amber-500/25 shadow-sm p-6 space-y-4">
            <div>
                <h3 class="text-lg font-bold text-white border-b border-white/10 pb-2">SaaS Registration &amp; Platform Contact</h3>
                <p class="text-sm text-gray-300 mt-2">These global settings control public shop registration and the WhatsApp number shown for upgrades and renewals.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase text-amber-300 mb-1">Platform Owner WhatsApp</label>
                    <input type="text" name="platform_whatsapp_number" value="{{ $site['platform_whatsapp_number'] ?? '' }}" placeholder="0300 0000000" class="w-full px-3.5 py-2 bg-white/10 border border-amber-500/30 rounded-xl text-sm text-white placeholder:text-gray-400">
                    <p class="text-xs text-gray-400 mt-1">Tenant subscription pages use this number for upgrade and renewal requests.</p>
                </div>
                <div class="rounded-xl bg-white/5 border border-white/10 p-4">
                    <input type="hidden" name="shop_registration_auto_approve" value="0">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="shop_registration_auto_approve" value="1" {{ filter_var($site['shop_registration_auto_approve'] ?? '1', FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' }} class="mt-1 rounded border-amber-500/40 text-amber-500">
                        <span>
                            <span class="block text-sm font-bold text-white">Auto-approve new shop registrations</span>
                            <span class="block text-xs text-gray-300 mt-1">When ON, a new shop starts its 14-day trial immediately. When OFF, the master admin approves each shop first.</span>
                        </span>
                    </label>
                </div>
            </div>
        </div>
        @endif

        <!-- 1. Brand & Logo -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-4">
            <h3 class="text-lg font-bold text-gray-900 border-b pb-2">1. Brand Identity &amp; Custom Logo</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Brand Name</label>
                    <input type="text" name="brand_name" value="{{ $site['brand_name'] }}" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Brand Accent Word</label>
                    <input type="text" name="brand_accent" value="{{ $site['brand_accent'] }}" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Tagline</label>
                    <input type="text" name="brand_tagline" value="{{ $site['brand_tagline'] }}" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-4 pt-2">
                @if(!empty($site['brand_logo']))
                    <img src="{{ asset('uploads/branding/' . $site['brand_logo']) }}" class="h-12 rounded-lg border p-1 bg-[#141418]">
                @endif
                <input type="file" name="brand_logo" accept="image/*" class="text-xs">
                @if(!empty($site['brand_logo']))
                    <label class="text-xs text-red-600 inline-flex items-center gap-1"><input type="checkbox" name="reset_brand_logo" value="1"> Reset Logo</label>
                @endif
            </div>
        </div>

        <!-- 2. Hero, Quick Stats & Floating Cards -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-4">
            <h3 class="text-lg font-bold text-gray-900 border-b pb-2">2. Hero Section, Stats &amp; Floating Cards</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Hero Badge</label>
                    <input type="text" name="hero_badge" value="{{ $site['hero_badge'] }}" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Hero Headline</label>
                    <input type="text" name="hero_headline" value="{{ $site['hero_headline'] }}" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Hero Subtitle</label>
                    <textarea name="hero_subtitle" rows="2" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">{{ $site['hero_subtitle'] }}</textarea>
                </div>
                <div class="md:col-span-2 flex items-center gap-4">
                    <label class="text-xs font-semibold uppercase text-gray-600">Hero Image:</label>
                    @if(!empty($site['hero_image']))
                        <img src="{{ asset('uploads/branding/' . $site['hero_image']) }}" class="h-12 rounded-lg border">
                    @endif
                    <input type="file" name="hero_image" accept="image/*" class="text-xs">
                    @if(!empty($site['hero_image']))
                        <label class="text-xs text-red-600 inline-flex items-center gap-1"><input type="checkbox" name="reset_hero_image" value="1"> Reset</label>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-6 gap-3 pt-2">
                @for($i = 1; $i <= 3; $i++)
                    <div>
                        <label class="block text-[11px] text-gray-500">Stat {{ $i }} Value</label>
                        <input type="text" name="stat_{{ $i }}_value" value="{{ $site["stat_{$i}_value"] }}" class="w-full px-3 py-1.5 border border-gray-200 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] text-gray-500">Stat {{ $i }} Label</label>
                        <input type="text" name="stat_{{ $i }}_label" value="{{ $site["stat_{$i}_label"] }}" class="w-full px-3 py-1.5 border border-gray-200 rounded-lg text-sm">
                    </div>
                @endfor
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <div><label class="block text-[11px] text-gray-500">Floating Card 1 Title</label><input type="text" name="floating_card_1_title" value="{{ $site['floating_card_1_title'] }}" class="w-full px-3 py-1.5 border border-gray-200 rounded-lg text-sm"></div>
                <div><label class="block text-[11px] text-gray-500">Floating Card 1 Value</label><input type="text" name="floating_card_1_value" value="{{ $site['floating_card_1_value'] }}" class="w-full px-3 py-1.5 border border-gray-200 rounded-lg text-sm"></div>
                <div><label class="block text-[11px] text-gray-500">Floating Card 2 Title</label><input type="text" name="floating_card_2_title" value="{{ $site['floating_card_2_title'] }}" class="w-full px-3 py-1.5 border border-gray-200 rounded-lg text-sm"></div>
                <div><label class="block text-[11px] text-gray-500">Floating Card 2 Value</label><input type="text" name="floating_card_2_value" value="{{ $site['floating_card_2_value'] }}" class="w-full px-3 py-1.5 border border-gray-200 rounded-lg text-sm"></div>
            </div>
        </div>

        <!-- 3. Showcase Photo Cards & Plans -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-5">
            <h3 class="text-lg font-bold text-gray-900 border-b pb-2">3. Showcase Photo Cards &amp; Plans</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Showcase Heading</label><input type="text" name="showcase_heading" value="{{ $site['showcase_heading'] }}" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm"></div>
                <div><label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Showcase Subheading</label><input type="text" name="showcase_subheading" value="{{ $site['showcase_subheading'] }}" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm"></div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @for($i = 0; $i < 3; $i++)
                    @php $sc = $site['showcase_cards_decoded'][$i] ?? ['badge' => '', 'title' => '', 'description' => '', 'image' => '']; @endphp
                    <div class="p-4 rounded-xl bg-gray-50 border border-gray-200/70 space-y-2">
                        <input type="hidden" name="showcase_cards[{{ $i }}][existing_image]" value="{{ $sc['image'] ?? '' }}">
                        <input type="text" name="showcase_cards[{{ $i }}][badge]" value="{{ $sc['badge'] ?? '' }}" placeholder="Badge" class="w-full px-3 py-1.5 border rounded-lg text-xs">
                        <input type="text" name="showcase_cards[{{ $i }}][title]" value="{{ $sc['title'] ?? '' }}" placeholder="Card Title" class="w-full px-3 py-1.5 border rounded-lg text-sm font-semibold">
                        <textarea name="showcase_cards[{{ $i }}][description]" rows="2" placeholder="Description" class="w-full px-3 py-1.5 border rounded-lg text-xs">{{ $sc['description'] ?? '' }}</textarea>
                        <input type="file" name="showcase_cards[{{ $i }}][image]" accept="image/*" class="text-xs w-full">
                    </div>
                @endfor
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t">
                <div><label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Plans Heading</label><input type="text" name="plans_heading" value="{{ $site['plans_heading'] }}" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm"></div>
                <div><label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Plans Subheading</label><input type="text" name="plans_subheading" value="{{ $site['plans_subheading'] }}" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm"></div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @for($i = 0; $i < 3; $i++)
                    @php $pl = $site['plans_cards_decoded'][$i] ?? ['name' => '', 'price' => '', 'period' => '', 'features' => []]; @endphp
                    <div class="p-4 rounded-xl bg-gray-50 border border-gray-200/70 space-y-2">
                        <input type="text" name="plans_cards[{{ $i }}][name]" value="{{ $pl['name'] ?? '' }}" placeholder="Plan Name" class="w-full px-3 py-1.5 border rounded-lg text-sm font-semibold">
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" name="plans_cards[{{ $i }}][price]" value="{{ $pl['price'] ?? '' }}" placeholder="Rs 4,500" class="w-full px-3 py-1.5 border rounded-lg text-xs">
                            <input type="text" name="plans_cards[{{ $i }}][period]" value="{{ $pl['period'] ?? '' }}" placeholder="per suit" class="w-full px-3 py-1.5 border rounded-lg text-xs">
                        </div>
                        <textarea name="plans_cards[{{ $i }}][features_text]" rows="3" placeholder="One feature per line" class="w-full px-3 py-1.5 border rounded-lg text-xs">{{ implode("\n", $pl['features'] ?? []) }}</textarea>
                    </div>
                @endfor
            </div>
        </div>

        <!-- 4. Sidebar Bottom Card & Footer -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-4">
            <h3 class="text-lg font-bold text-gray-900 border-b pb-2">4. Sidebar Bottom Card &amp; Footer</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div><label class="block text-xs text-gray-600 mb-1">Sidebar Card Title</label><input type="text" name="sidebar_card_title" value="{{ $site['sidebar_card_title'] }}" class="w-full px-3 py-2 border rounded-xl text-sm"></div>
                <div><label class="block text-xs text-gray-600 mb-1">Sidebar Highlight</label><input type="text" name="sidebar_card_highlight" value="{{ $site['sidebar_card_highlight'] }}" class="w-full px-3 py-2 border rounded-xl text-sm"></div>
                <div><label class="block text-xs text-gray-600 mb-1">Sidebar Subtitle</label><input type="text" name="sidebar_card_subtitle" value="{{ $site['sidebar_card_subtitle'] }}" class="w-full px-3 py-2 border rounded-xl text-sm"></div>
                <div><label class="block text-xs text-gray-600 mb-1">Sidebar Card Image</label><input type="file" name="sidebar_card_image" accept="image/*" class="text-xs"></div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                <div><label class="block text-xs text-gray-600 mb-1">Footer Title</label><input type="text" name="footer_title" value="{{ $site['footer_title'] }}" class="w-full px-3 py-2 border rounded-xl text-sm"></div>
                <div><label class="block text-xs text-gray-600 mb-1">Support Email</label><input type="email" name="footer_email" value="{{ $site['footer_email'] }}" class="w-full px-3 py-2 border rounded-xl text-sm"></div>
                <div><label class="block text-xs text-gray-600 mb-1">Footer Description</label><input type="text" name="footer_description" value="{{ $site['footer_description'] }}" class="w-full px-3 py-2 border rounded-xl text-sm"></div>
            </div>
        </div>

        <!-- 5. Unlimited Custom Dynamic Sections Builder -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-4">
            <div class="flex items-center justify-between border-b pb-2">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">5. Unlimited Custom Dynamic Sections</h3>
                    <p class="text-xs text-gray-500">Each section auto-adds a smooth-scroll link to the Home Page navbar.</p>
                </div>
                <button type="button" id="addCustomSectionBtn" class="px-4 py-2 rounded-xl bg-[#141418] text-amber-400 text-xs font-bold hover:bg-gray-900">
                    <i class="fas fa-plus mr-1"></i> Add Section
                </button>
            </div>

            <div id="customSectionsContainer" class="space-y-4">
                @foreach($site['custom_sections_decoded'] as $idx => $sec)
                    <div class="p-4 rounded-xl bg-gray-50 border border-gray-200 space-y-3 custom-section-item">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <input type="text" name="custom_sections[{{ $idx }}][nav_label]" value="{{ $sec['nav_label'] ?? '' }}" placeholder="Navbar Link Name" class="px-3 py-2 border rounded-lg text-sm">
                            <input type="text" name="custom_sections[{{ $idx }}][badge]" value="{{ $sec['badge'] ?? '' }}" placeholder="Badge" class="px-3 py-2 border rounded-lg text-sm">
                            <input type="text" name="custom_sections[{{ $idx }}][title]" value="{{ $sec['title'] ?? '' }}" placeholder="Section Title" class="px-3 py-2 border rounded-lg text-sm font-semibold">
                        </div>
                        <textarea name="custom_sections[{{ $idx }}][description]" rows="3" placeholder="Multi-line description..." class="w-full px-3 py-2 border rounded-lg text-sm">{{ $sec['description'] ?? '' }}</textarea>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <input type="text" name="custom_sections[{{ $idx }}][cta_text]" value="{{ $sec['cta_text'] ?? '' }}" placeholder="CTA Button Text" class="px-3 py-2 border rounded-lg text-sm">
                            <input type="text" name="custom_sections[{{ $idx }}][cta_url]" value="{{ $sec['cta_url'] ?? '' }}" placeholder="CTA URL (e.g. /ecommerce/shop)" class="px-3 py-2 border rounded-lg text-sm">
                        </div>
                        @if(!empty($sec['images']))
                            <div class="flex flex-wrap gap-3">
                                @foreach($sec['images'] as $img)
                                    <div class="text-center">
                                        <input type="hidden" name="custom_sections[{{ $idx }}][existing_images][]" value="{{ $img }}">
                                        <img src="{{ asset('uploads/branding/' . $img) }}" class="h-14 w-14 object-cover rounded-lg border">
                                        <label class="block text-[10px] text-red-600 mt-1"><input type="checkbox" name="custom_sections[{{ $idx }}][remove_images][]" value="{{ $img }}"> Remove</label>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Upload Gallery Images (Multiple)</label>
                            <input type="file" name="custom_sections[{{ $idx }}][new_images][]" multiple accept="image/*" class="text-xs">
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </form>

</div>

<script>
    let sectionIdx = {{ count($site['custom_sections_decoded'] ?? []) }};
    document.getElementById('addCustomSectionBtn')?.addEventListener('click', function() {
        const container = document.getElementById('customSectionsContainer');
        const html = `
            <div class="p-4 rounded-xl bg-gray-50 border border-gray-200 space-y-3 custom-section-item">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <input type="text" name="custom_sections[${sectionIdx}][nav_label]" placeholder="Navbar Link Name" class="px-3 py-2 border rounded-lg text-sm">
                    <input type="text" name="custom_sections[${sectionIdx}][badge]" placeholder="Badge" class="px-3 py-2 border rounded-lg text-sm">
                    <input type="text" name="custom_sections[${sectionIdx}][title]" placeholder="Section Title" class="px-3 py-2 border rounded-lg text-sm font-semibold">
                </div>
                <textarea name="custom_sections[${sectionIdx}][description]" rows="3" placeholder="Multi-line description..." class="w-full px-3 py-2 border rounded-lg text-sm"></textarea>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <input type="text" name="custom_sections[${sectionIdx}][cta_text]" placeholder="CTA Button Text" class="px-3 py-2 border rounded-lg text-sm">
                    <input type="text" name="custom_sections[${sectionIdx}][cta_url]" placeholder="CTA URL" class="px-3 py-2 border rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Upload Gallery Images (Multiple)</label>
                    <input type="file" name="custom_sections[${sectionIdx}][new_images][]" multiple accept="image/*" class="text-xs">
                </div>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', html);
        sectionIdx++;
    });
</script>
@endsection
