@extends('layouts.app')

@section('content')
@php
    $currency = $activeBranch->currency_symbol ?? 'PKR';
    $siteData = $site ?? \App\Services\TenantContext::allFor();
    $showcaseCards = $siteData['showcase_cards_decoded'] ?? [];
    $plansCards = $siteData['plans_cards_decoded'] ?? [];
    $customSections = $siteData['custom_sections_decoded'] ?? [];
    $waNumber = $activeBranch?->whatsapp ? preg_replace('/[^0-9]/', '', $activeBranch->whatsapp) : null;
@endphp

<!-- Luxury Dark Charcoal + Gold Hero Section (100% Per-Client Dynamic) -->
<section class="bg-[#141418] text-white relative overflow-hidden">
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,_rgba(245,158,11,0.14),_transparent_55%)] pointer-events-none"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 lg:py-20 relative z-10">

        @if(session('success'))
            <div class="mb-6 px-4 py-3 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-sm">
                <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            <!-- Left Hero -->
            <div class="lg:col-span-7 space-y-6">
                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-amber-500/15 border border-amber-500/30 text-amber-300 text-xs font-semibold uppercase tracking-widest">
                    <i class="fas fa-crown"></i>
                    <span>{{ $siteData['hero_badge'] }}</span>
                </div>

                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-bold leading-tight tracking-tight">
                    {{ $siteData['hero_headline'] }}
                </h1>

                <p class="text-gray-300 text-lg max-w-2xl leading-relaxed">
                    {{ $siteData['hero_subtitle'] }}
                </p>

                <!-- Quick Order Tracking Bar -->
                <form action="{{ storefront_route('track-order') }}" method="GET" class="bg-white/5 border border-amber-500/25 rounded-2xl p-2 flex flex-col sm:flex-row gap-2 max-w-xl">
                    <div class="flex-1 flex items-center px-3">
                        <i class="fas fa-receipt text-amber-400 mr-2.5"></i>
                        <input type="text" name="order_number" placeholder="Enter Order # to track status..." class="w-full bg-transparent border-0 text-white placeholder-gray-400 text-sm focus:outline-none py-2">
                    </div>
                    <button type="submit" class="px-5 py-2.5 bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-bold rounded-xl text-sm hover:from-amber-400 hover:to-amber-500 transition">
                        Track Order
                    </button>
                </form>

                <div class="flex flex-wrap gap-3 pt-1">
                    <a href="{{ storefront_route('shop') }}" class="inline-flex items-center px-6 py-3 bg-white text-[#141418] font-bold rounded-xl hover:bg-amber-400 transition shadow-lg">
                        Explore Designs <i class="fas fa-arrow-right ml-2"></i>
                    </a>
                    @guest
                        <a href="{{ route('shop.register') }}" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-bold rounded-xl hover:from-amber-400 hover:to-amber-500 transition shadow-lg">
                            <i class="fas fa-store mr-2"></i> Start Free Trial
                        </a>
                    @endguest
                    @if($waNumber)
                        <a href="https://wa.me/{{ $waNumber }}" target="_blank" class="inline-flex items-center px-6 py-3 bg-emerald-500/15 border border-emerald-500/40 text-emerald-300 font-semibold rounded-xl hover:bg-emerald-500/25 transition">
                            <i class="fab fa-whatsapp mr-2 text-lg"></i> WhatsApp Atelier
                        </a>
                    @endif
                </div>

                <!-- Dynamic Quick Stats -->
                <div class="grid grid-cols-3 gap-4 pt-6 border-t border-white/10">
                    <div>
                        <p class="text-2xl font-bold text-amber-400">{{ $siteData['stat_1_value'] }}</p>
                        <p class="text-xs text-gray-400 uppercase tracking-wider">{{ $siteData['stat_1_label'] }}</p>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-amber-400">{{ $siteData['stat_2_value'] }}</p>
                        <p class="text-xs text-gray-400 uppercase tracking-wider">{{ $siteData['stat_2_label'] }}</p>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-amber-400">{{ $siteData['stat_3_value'] }}</p>
                        <p class="text-xs text-gray-400 uppercase tracking-wider">{{ $siteData['stat_3_label'] }}</p>
                    </div>
                </div>
            </div>

            <!-- Right Hero Image + Floating Metric Cards -->
            <div class="lg:col-span-5 space-y-4">
                @if(!empty($siteData['hero_image']))
                    <div class="rounded-3xl overflow-hidden border border-amber-500/30 shadow-2xl">
                        <img src="{{ asset('uploads/branding/' . $siteData['hero_image']) }}" alt="Hero" class="w-full h-72 object-cover">
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-4">
                    <div class="rounded-2xl bg-[#1d1d24] border border-amber-500/25 p-4">
                        <span class="text-[11px] uppercase tracking-wider text-amber-400 font-semibold">{{ $siteData['floating_card_1_title'] }}</span>
                        <p class="text-sm font-bold text-white mt-1">{{ $siteData['floating_card_1_value'] }}</p>
                    </div>
                    <div class="rounded-2xl bg-[#1d1d24] border border-amber-500/25 p-4">
                        <span class="text-[11px] uppercase tracking-wider text-amber-400 font-semibold">{{ $siteData['floating_card_2_title'] }}</span>
                        <p class="text-sm font-bold text-white mt-1">{{ $siteData['floating_card_2_value'] }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-16">

    <!-- Dynamic Showcase Photo Cards -->
    @if(!empty($showcaseCards))
    <section>
        <div class="text-center max-w-2xl mx-auto mb-10">
            <span class="text-xs font-bold uppercase tracking-widest text-amber-600">Atelier Highlights</span>
            <h2 class="text-3xl font-bold text-gray-900 mt-1">{{ $siteData['showcase_heading'] }}</h2>
            <p class="text-gray-600 mt-1">{{ $siteData['showcase_subheading'] }}</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach($showcaseCards as $card)
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden hover:shadow-xl transition">
                    <div class="h-48 bg-[#141418] flex items-center justify-center overflow-hidden">
                        @if(!empty($card['image']))
                            <img src="{{ asset('uploads/branding/' . $card['image']) }}" alt="{{ $card['title'] ?? '' }}" class="w-full h-full object-cover">
                        @else
                            <i class="fas fa-vest text-5xl text-amber-400/50"></i>
                        @endif
                    </div>
                    <div class="p-6">
                        @if(!empty($card['badge']))
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase bg-amber-50 text-amber-700">{{ $card['badge'] }}</span>
                        @endif
                        <h3 class="text-lg font-bold text-gray-900 mt-2">{{ $card['title'] ?? '' }}</h3>
                        <p class="text-sm text-gray-600 mt-1">{{ $card['description'] ?? '' }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
    @endif

    <!-- Featured Designs from DB -->
    <section>
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4 mb-8">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-amber-600">Curated Collection</span>
                <h2 class="text-3xl font-bold text-gray-900 mt-1">{{ $settings['featured_section_title'] }}</h2>
                <p class="text-gray-600 mt-1">{{ $settings['featured_section_subtitle'] }}</p>
            </div>
            <a href="{{ storefront_route('shop') }}" class="inline-flex items-center px-5 py-2.5 bg-[#141418] text-amber-400 text-sm font-semibold rounded-xl hover:bg-gray-800 transition">
                View All Designs <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @forelse($featuredDesigns as $design)
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden hover:shadow-xl transition group">
                    <a href="{{ storefront_route('design', $design->slug) }}" class="block h-52 bg-gradient-to-br from-[#1b1b22] to-[#2a2a34] flex items-center justify-center overflow-hidden">
                        @if($design->image)
                            <img src="{{ asset('uploads/designs/' . $design->image) }}" alt="{{ $design->name }}" class="h-full w-full object-cover group-hover:scale-105 transition duration-300">
                        @else
                            <i class="fas fa-tshirt fa-4x text-amber-400/60"></i>
                        @endif
                    </a>
                    <div class="p-5">
                        <div class="flex justify-between items-center mb-2">
                            <span class="text-[11px] font-semibold uppercase tracking-wider bg-amber-50 text-amber-700 px-2.5 py-1 rounded-full">{{ ucfirst($design->category) }}</span>
                            <span class="text-[11px] font-medium bg-gray-100 text-gray-600 px-2.5 py-1 rounded-full">{{ ucfirst($design->gender) }}</span>
                        </div>
                        <a href="{{ storefront_route('design', $design->slug) }}" class="block font-bold text-gray-900 hover:text-amber-600 transition mb-1">
                            {{ $design->name }}
                        </a>
                        <div class="flex justify-between items-center pt-3 border-t border-gray-100 mt-3">
                            <span class="text-lg font-bold text-gray-900">{{ \App\Support\Money::format($design->price) }}</span>
                            <form action="{{ storefront_route('cart.add') }}" method="POST">
                                @csrf
                                <input type="hidden" name="design_id" value="{{ $design->id }}">
                                <button type="submit" class="px-3.5 py-2 bg-[#141418] text-amber-400 text-xs font-semibold rounded-lg hover:bg-amber-500 hover:text-[#141418] transition">
                                    <i class="fas fa-cart-plus mr-1"></i> Add
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white rounded-2xl border border-dashed border-gray-300 text-center py-12 text-gray-500">
                    No active designs found yet.
                </div>
            @endforelse
        </div>
    </section>

    <!-- Unlimited Custom Dynamic Sections (with Interactive Gallery) -->
    @foreach($customSections as $sIdx => $sec)
        <section id="{{ $sec['slug'] ?? ('section-' . $sIdx) }}" class="scroll-mt-24 bg-white rounded-3xl border border-gray-100 shadow-sm p-8 lg:p-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="{{ !empty($sec['images']) ? 'lg:col-span-6' : 'lg:col-span-12' }} space-y-4">
                    @if(!empty($sec['badge']))
                        <span class="inline-block px-3 py-1 rounded-full bg-amber-50 text-amber-700 text-xs font-bold uppercase tracking-wider">{{ $sec['badge'] }}</span>
                    @endif
                    <h2 class="text-3xl font-bold text-gray-900">{{ $sec['title'] ?? '' }}</h2>
                    <p class="text-gray-600 text-sm leading-relaxed">{!! nl2br(e($sec['description'] ?? '')) !!}</p>
                    @if(!empty($sec['cta_text']) && !empty($sec['cta_url']))
                        <div class="pt-2">
                            <a href="{{ $sec['cta_url'] }}" class="inline-block px-6 py-3 rounded-xl bg-[#141418] text-amber-400 font-bold text-sm hover:bg-gray-900 transition">
                                {{ $sec['cta_text'] }}
                            </a>
                        </div>
                    @endif
                </div>

                @if(!empty($sec['images']))
                <div class="lg:col-span-6 space-y-3">
                    <div class="rounded-2xl overflow-hidden bg-[#141418] h-72 border border-gray-200">
                        <img id="sec-main-img-{{ $sIdx }}" src="{{ asset('uploads/branding/' . $sec['images'][0]) }}" class="w-full h-full object-cover">
                    </div>
                    @if(count($sec['images']) > 1)
                    <div class="flex gap-2 overflow-x-auto pb-1">
                        @foreach($sec['images'] as $gImg)
                            <button type="button" onclick="document.getElementById('sec-main-img-{{ $sIdx }}').src='{{ asset('uploads/branding/' . $gImg) }}'"
                                class="w-16 h-16 rounded-xl overflow-hidden border-2 border-transparent hover:border-amber-500 shrink-0">
                                <img src="{{ asset('uploads/branding/' . $gImg) }}" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                    @endif
                </div>
                @endif
            </div>
        </section>
    @endforeach

    <!-- Dynamic Plans Cards -->
    @if(!empty($plansCards))
    <section>
        <div class="text-center max-w-2xl mx-auto mb-10">
            <span class="text-xs font-bold uppercase tracking-widest text-amber-600">Packages</span>
            <h2 class="text-3xl font-bold text-gray-900 mt-1">{{ $siteData['plans_heading'] }}</h2>
            <p class="text-gray-600 mt-1">{{ $siteData['plans_subheading'] }}</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach($plansCards as $pIdx => $plan)
                <div class="rounded-2xl p-7 border {{ $pIdx === 1 ? 'bg-[#141418] text-white border-amber-500/40 shadow-xl' : 'bg-white text-gray-900 border-gray-100 shadow-sm' }}">
                    <h3 class="text-lg font-bold">{{ $plan['name'] ?? '' }}</h3>
                    <div class="mt-3 flex items-baseline gap-2">
                        <span class="text-3xl font-extrabold {{ $pIdx === 1 ? 'text-amber-400' : 'text-gray-900' }}">{{ $plan['price'] ?? '' }}</span>
                        <span class="text-xs {{ $pIdx === 1 ? 'text-gray-400' : 'text-gray-500' }}">{{ $plan['period'] ?? '' }}</span>
                    </div>
                    <ul class="mt-5 space-y-2.5 text-sm {{ $pIdx === 1 ? 'text-gray-300' : 'text-gray-600' }}">
                        @foreach($plan['features'] ?? [] as $feat)
                            <li><i class="fas fa-check text-amber-500 mr-2"></i>{{ $feat }}</li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>
    @endif

</div>
@endsection
