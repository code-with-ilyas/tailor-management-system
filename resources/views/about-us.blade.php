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
            <i class="fas fa-award"></i> Our Heritage & Craft
        </span>
        <h1 class="text-4xl lg:text-5xl font-bold mb-4">About {{ $shopName }}</h1>
        <p class="text-gray-300 max-w-2xl mx-auto text-lg">
            {{ $activeBranch?->tagline ?? 'Precision bespoke tailoring, master cutting, and timeless craftsmanship.' }}
        </p>
    </div>
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-16">
    <!-- Story & Craftsmanship -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 items-center">
        <div class="bg-[#141418] rounded-3xl p-8 lg:p-12 text-white border border-amber-500/20 shadow-xl">
            <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-amber-400 to-amber-600 text-[#141418] flex items-center justify-center mb-6">
                <i class="fas fa-cut text-2xl"></i>
            </div>
            <h2 class="text-2xl font-bold mb-4">Master Tailoring Across Every Stitch</h2>
            <p class="text-gray-300 leading-relaxed mb-6">
                {{ $activeBranch?->description ?? 'At ' . $shopName . ', every garment is individually measured, drafted by master cutters, and stitched with attention to every collar, cuff, and seam.' }}
            </p>
            <div class="bg-white/5 border-l-4 border-amber-400 p-4 rounded-r-xl italic text-amber-200 text-sm">
                "A well-tailored suit is not just clothing — it is confidence crafted to your exact measurements."
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mb-4">
                    <i class="fas fa-ruler-combined text-lg"></i>
                </div>
                <h3 class="font-bold text-gray-900 mb-1">Exact Measurements</h3>
                <p class="text-sm text-gray-600">Saved measurement profiles for effortless repeat orders across all branches.</p>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mb-4">
                    <i class="fas fa-user-tie text-lg"></i>
                </div>
                <h3 class="font-bold text-gray-900 mb-1">Master Cutters & Tailors</h3>
                <p class="text-sm text-gray-600">Dedicated cutting masters and specialist tailors assigned to every order.</p>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mb-4">
                    <i class="fas fa-check-double text-lg"></i>
                </div>
                <h3 class="font-bold text-gray-900 mb-1">Quality Checked</h3>
                <p class="text-sm text-gray-600">Multi-stage inspection before your garment is marked ready for delivery.</p>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mb-4">
                    <i class="fas fa-store text-lg"></i>
                </div>
                <h3 class="font-bold text-gray-900 mb-1">{{ $branches->count() }} {{ Str::plural('Branch', $branches->count()) }}</h3>
                <p class="text-sm text-gray-600">Unified customer records and live order tracking across our shop network.</p>
            </div>
        </div>
    </div>
</div>
@endsection
