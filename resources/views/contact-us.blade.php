@extends('layouts.app')

@section('content')
@php
    $shopName = $activeBranch->name ?? config('app.name', 'Tailor Studio');
    $branches = $allBranches ?? collect();
@endphp

<!-- Luxury Hero Banner -->
<section class="bg-[#141418] text-white py-16 border-b border-amber-500/20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <span class="inline-flex items-center gap-2 px-4 py-1 rounded-full bg-amber-500/15 border border-amber-500/30 text-amber-300 text-xs font-semibold uppercase tracking-widest mb-4">
            <i class="fas fa-headset"></i> Get In Touch
        </span>
        <h1 class="text-4xl lg:text-5xl font-bold mb-4">Contact {{ $shopName }}</h1>
        <p class="text-gray-300 max-w-2xl mx-auto text-lg">
            Reach out to our active branch for custom tailoring inquiries, appointments, or order support.
        </p>
    </div>
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Active Branch Details -->
        <div class="lg:col-span-5 bg-[#141418] text-white rounded-3xl p-8 border border-amber-500/20 space-y-6">
            <div>
                <span class="text-xs uppercase tracking-widest text-amber-400 font-semibold">Active Shop</span>
                <h2 class="text-2xl font-bold mt-1">{{ $shopName }}</h2>
            </div>

            <div class="space-y-4 text-sm text-gray-300">
                @if($activeBranch?->address)
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-lg bg-amber-500/15 text-amber-400 flex items-center justify-center shrink-0">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div>
                        <p class="font-semibold text-white">Address</p>
                        <p>{{ $activeBranch->address }}{{ $activeBranch->city ? ', ' . $activeBranch->city : '' }}</p>
                    </div>
                </div>
                @endif

                @if($activeBranch?->phone)
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-lg bg-amber-500/15 text-amber-400 flex items-center justify-center shrink-0">
                        <i class="fas fa-phone-alt"></i>
                    </div>
                    <div>
                        <p class="font-semibold text-white">Phone</p>
                        <p>{{ $activeBranch->phone }}</p>
                    </div>
                </div>
                @endif

                @if($activeBranch?->whatsapp)
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-lg bg-amber-500/15 text-amber-400 flex items-center justify-center shrink-0">
                        <i class="fab fa-whatsapp"></i>
                    </div>
                    <div>
                        <p class="font-semibold text-white">WhatsApp</p>
                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $activeBranch->whatsapp) }}" target="_blank" class="text-amber-300 hover:underline">
                            {{ $activeBranch->whatsapp }} (Chat Now)
                        </a>
                    </div>
                </div>
                @endif

                @if($activeBranch?->email)
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-lg bg-amber-500/15 text-amber-400 flex items-center justify-center shrink-0">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div>
                        <p class="font-semibold text-white">Email</p>
                        <p>{{ $activeBranch->email }}</p>
                    </div>
                </div>
                @endif

                @if($activeBranch?->opening_hours)
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-lg bg-amber-500/15 text-amber-400 flex items-center justify-center shrink-0">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div>
                        <p class="font-semibold text-white">Opening Hours</p>
                        <p>{{ $activeBranch->opening_hours }}</p>
                    </div>
                </div>
                @endif
            </div>
        </div>

        <!-- Customer Registration / Newsletter & Quick Actions -->
        <div class="lg:col-span-7 bg-white rounded-3xl p-8 border border-gray-100 shadow-sm space-y-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Need Help or Want to Track an Order?</h2>
                <p class="text-gray-600 text-sm mt-1">Use our instant order tracker or create your customer account to view saved measurements and order history.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <a href="{{ storefront_route('track-order') }}" class="p-5 rounded-2xl border border-gray-200 hover:border-amber-500 transition group">
                    <i class="fas fa-search text-2xl text-amber-600 mb-3"></i>
                    <h3 class="font-bold text-gray-900 group-hover:text-amber-600">Track Your Order</h3>
                    <p class="text-xs text-gray-500 mt-1">Check real-time cutting & stitching status</p>
                </a>
                <a href="{{ storefront_route('register') }}" class="p-5 rounded-2xl border border-gray-200 hover:border-amber-500 transition group">
                    <i class="fas fa-user-plus text-2xl text-amber-600 mb-3"></i>
                    <h3 class="font-bold text-gray-900 group-hover:text-amber-600">Customer Account</h3>
                    <p class="text-xs text-gray-500 mt-1">Register to manage orders & measurements</p>
                </a>
            </div>

            <!-- Newsletter Subscribe -->
            <div class="bg-[#141418] rounded-2xl p-6 text-white">
                <h3 class="font-bold text-lg mb-1">Subscribe for Seasonal Collections</h3>
                <p class="text-xs text-gray-400 mb-4">Get notified about new bespoke designs and festive tailoring slots.</p>
                <form action="{{ storefront_route('subscribe') }}" method="POST" class="flex flex-col sm:flex-row gap-3">
                    @csrf
                    <input type="email" name="email" required placeholder="Enter your email address..." class="flex-1 px-4 py-2.5 rounded-xl bg-white/10 border border-white/20 text-white placeholder-gray-400 text-sm focus:outline-none focus:border-amber-400">
                    <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-bold rounded-xl text-sm hover:from-amber-400 hover:to-amber-500 transition">
                        Subscribe
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
