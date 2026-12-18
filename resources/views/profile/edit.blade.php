@extends('layouts.master')

@section('title', 'My Profile - ' . ($activeBranch->name ?? 'Tailor POS'))
@section('page_title', 'My Profile')
@section('page_subtitle', 'Manage your profile photo, personal details & security')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">

    <!-- Luxury Dark Charcoal + Gold Profile Banner -->
    <div class="bg-[#141418] text-white rounded-3xl p-6 sm:p-8 border border-amber-500/20 shadow-lg flex flex-col sm:flex-row items-center gap-6">
        <div class="relative shrink-0">
            @if(auth()->user()->profile_image)
                <img src="{{ asset('uploads/profiles/' . auth()->user()->profile_image) }}" alt="{{ auth()->user()->name }}"
                     class="w-24 h-24 rounded-2xl object-cover border-2 border-amber-400 shadow-lg">
            @else
                <div class="w-24 h-24 rounded-2xl bg-gradient-to-br from-amber-400 to-amber-600 text-[#141418] flex items-center justify-center font-extrabold text-3xl shadow-lg uppercase">
                    {{ substr(auth()->user()->name, 0, 2) }}
                </div>
            @endif
        </div>
        <div class="text-center sm:text-left flex-1">
            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 mb-1">
                <h2 class="text-2xl font-bold text-white">{{ auth()->user()->name }}</h2>
                <span class="px-3 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-amber-500 text-[#141418]">
                    {{ str_replace('_', ' ', auth()->user()->role) }}
                </span>
            </div>
            <p class="text-sm text-gray-300">{{ auth()->user()->email }}</p>
            <p class="text-xs text-amber-400 mt-1">
                <i class="fas fa-store mr-1"></i> {{ $activeBranch->name ?? 'All Branches' }}
            </p>
        </div>
        <a href="{{ route('home') }}" class="px-4 py-2 rounded-xl bg-white/5 border border-amber-500/30 text-amber-300 text-xs font-semibold hover:bg-amber-500/15 transition">
            <i class="fas fa-home mr-1.5"></i> Public Home
        </a>
    </div>

    <!-- Side-by-Side Balanced Profile Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">
        <!-- Left: Profile Information & Image Upload -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 sm:p-8 flex flex-col justify-between">
            @include('profile.partials.update-profile-information-form')
        </div>

        <!-- Right: Update Password -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 sm:p-8 flex flex-col justify-between">
            @include('profile.partials.update-password-form')
        </div>
    </div>

    <!-- Bottom: Danger Zone -->
    <div class="bg-white rounded-2xl border border-red-100 shadow-sm p-6 sm:p-8">
        @include('profile.partials.delete-user-form')
    </div>

</div>
@endsection
