@extends('layouts.master')

@section('title', 'Subscription Required - Bespoke Tailor')
@section('page_title', 'Subscription Required')
@section('page_subtitle', 'Your shop data is safe and available in read-only mode')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-3xl border border-amber-200 shadow-sm overflow-hidden">
        <div class="bg-[#141418] text-white p-8 text-center">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-amber-500/15 text-amber-400 flex items-center justify-center text-2xl">
                <i class="fas fa-lock"></i>
            </div>
            <h2 class="text-2xl font-bold mt-4">{{ $state === 'pending_approval' ? 'Shop Approval Pending' : 'Subscription Renewal Required' }}</h2>
            <p class="text-sm text-gray-300 mt-2">{{ $tenant->name }} is currently in read-only mode.</p>
        </div>
        <div class="p-8 space-y-5 text-sm text-gray-600">
            @if($state === 'pending_approval')
                <p>Your shop registration has been received. The 14-day trial will start as soon as the platform owner approves your shop. You can sign in and view this page while approval is pending.</p>
            @else
                <p>Your paid period and grace period have ended. Your customers, orders, measurements, payments and reports remain safe. You can view them, but creating or editing records is paused until the subscription is renewed.</p>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="rounded-xl bg-gray-50 border border-gray-200 p-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Plan</p>
                    <p class="font-bold text-gray-900 mt-1">{{ $tenant->plan?->name ?? 'Starter' }}</p>
                </div>
                <div class="rounded-xl bg-gray-50 border border-gray-200 p-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Period Ended</p>
                    <p class="font-bold text-gray-900 mt-1">{{ ($tenant->subscription_ends_at ?? $tenant->trial_ends_at)?->format('d M Y') ?? '—' }}</p>
                </div>
                <div class="rounded-xl bg-gray-50 border border-gray-200 p-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Status</p>
                    <p class="font-bold text-gray-900 mt-1">{{ ucfirst(str_replace('_', ' ', $state)) }}</p>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-3">
                @if($upgradeWhatsAppUrl)
                    <a href="{{ $upgradeWhatsAppUrl }}" target="_blank" rel="noopener" class="flex-1 text-center px-5 py-3 rounded-xl bg-emerald-500 text-white font-bold hover:bg-emerald-600 transition">
                        <i class="fab fa-whatsapp mr-2"></i>Renew on WhatsApp
                    </a>
                @endif
                <a href="{{ route('subscription.index') }}" class="flex-1 text-center px-5 py-3 rounded-xl bg-[#141418] text-amber-400 font-bold hover:bg-gray-900 transition">View Subscription</a>
                <a href="{{ route('dashboard') }}" class="flex-1 text-center px-5 py-3 rounded-xl bg-gray-100 text-gray-800 font-bold hover:bg-gray-200 transition">View Dashboard</a>
            </div>

            @unless($upgradeWhatsAppUrl)
                <p class="text-xs text-gray-500">The platform WhatsApp number has not been configured yet. Please contact the platform owner through your usual channel.</p>
            @endunless
        </div>
    </div>
</div>
@endsection
