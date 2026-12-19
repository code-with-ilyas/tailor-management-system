@extends('layouts.master')

@section('title', 'My Subscription - Bespoke Tailor')
@section('page_title', 'My Subscription')
@section('page_subtitle', 'Plan, trial dates, usage and upgrade request')

@section('content')
@php
    $stateLabels = [
        'pending_approval' => ['Pending Approval', 'bg-blue-100 text-blue-800'],
        'trial' => ['Free Trial', 'bg-amber-100 text-amber-800'],
        'active' => ['Active', 'bg-emerald-100 text-emerald-800'],
        'past_due' => ['Past Due — Grace Period', 'bg-orange-100 text-orange-800'],
        'suspended' => ['Suspended — Read Only', 'bg-red-100 text-red-800'],
    ];
    [$stateLabel, $stateClass] = $stateLabels[$state] ?? [ucfirst(str_replace('_', ' ', $state)), 'bg-gray-100 text-gray-800'];
    $periodEnd = $state === 'trial' ? $tenant->trial_ends_at : $tenant->subscription_ends_at;
@endphp

<div class="space-y-6">
    <div class="bg-[#141418] text-white rounded-2xl p-6 border border-amber-500/20 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-widest text-amber-400">Subscription</span>
            <h2 class="text-2xl font-bold mt-1">{{ $tenant->name }}</h2>
            <p class="text-sm text-gray-300 mt-1">Shop link: <a href="{{ route('storefront.home', ['tenantSlug' => $tenant->slug]) }}" target="_blank" class="text-amber-300 hover:underline">/shop/{{ $tenant->slug }}</a></p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <span class="px-3 py-1.5 rounded-full text-xs font-bold {{ $stateClass }}">{{ $stateLabel }}</span>
            @if($upgradeWhatsAppUrl)
                <a href="{{ $upgradeWhatsAppUrl }}" target="_blank" rel="noopener" class="px-4 py-2.5 rounded-xl bg-emerald-500 text-white text-sm font-bold hover:bg-emerald-600 transition">
                    <i class="fab fa-whatsapp mr-2"></i>Request Upgrade / Renewal
                </a>
            @else
                <span class="text-xs text-amber-200">Platform WhatsApp number is not set yet. Please contact the platform owner.</span>
            @endif
        </div>
    </div>

    @if($state === 'past_due')
        <div class="p-4 rounded-2xl bg-orange-50 border border-orange-200 text-orange-900 text-sm">
            <strong>Payment is due.</strong> Your shop is in the 7-day grace period until {{ $tenant->grace_ends_at?->format('d M Y') }}. Please renew to avoid read-only access.
        </div>
    @elseif($state === 'suspended')
        <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-900 text-sm">
            <strong>Your shop is read-only.</strong> You can view records, but new entries are paused until the subscription is renewed or approved.
        </div>
    @elseif($state === 'pending_approval')
        <div class="p-4 rounded-2xl bg-blue-50 border border-blue-200 text-blue-900 text-sm">
            <strong>Approval is pending.</strong> Your trial will start when the platform owner approves your shop.
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Current Plan</p>
            <p class="text-2xl font-bold text-gray-900 mt-2">{{ $plan?->name ?? 'No plan assigned' }}</p>
            <p class="text-sm text-gray-500 mt-1">{{ $plan ? \App\Support\Money::format($plan->price) . ' / ' . ($plan->billing_days ?? 30) . ' days' : 'Ask the platform owner to assign a plan.' }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500">{{ $state === 'trial' ? 'Trial Ends' : 'Paid Period Ends' }}</p>
            <p class="text-2xl font-bold text-gray-900 mt-2">{{ $tenant->subscription_type === 'lifetime' ? 'Lifetime' : ($periodEnd?->format('d M Y') ?? '—') }}</p>
            <p class="text-sm text-gray-500 mt-1">
                @if($state === 'trial' && $periodEnd)
                    {{ max(0, now()->startOfDay()->diffInDays($periodEnd->copy()->startOfDay(), false)) }} day(s) remaining
                @elseif($state === 'past_due' && $tenant->grace_ends_at)
                    Grace ends {{ $tenant->grace_ends_at->format('d M Y') }}
                @else
                    Subscription status: {{ $stateLabel }}
                @endif
            </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Branches</p>
            <p class="text-2xl font-bold text-gray-900 mt-2">{{ $usage['branches'] }} <span class="text-base text-gray-400">/ {{ $usage['branch_limit'] ?? '∞' }}</span></p>
            <div class="h-2 rounded-full bg-gray-100 mt-3 overflow-hidden"><div class="h-full bg-amber-500" style="width: {{ $usage['branch_limit'] ? min(100, ($usage['branches'] / max(1, $usage['branch_limit'])) * 100) : 8 }}%"></div></div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Orders This Month</p>
            <p class="text-2xl font-bold text-gray-900 mt-2">{{ number_format($usage['orders_this_month']) }} <span class="text-base text-gray-400">/ {{ $usage['orders_limit'] ? number_format($usage['orders_limit']) : '∞' }}</span></p>
            <div class="h-2 rounded-full bg-gray-100 mt-3 overflow-hidden"><div class="h-full bg-amber-500" style="width: {{ $usage['orders_limit'] ? min(100, ($usage['orders_this_month'] / max(1, $usage['orders_limit'])) * 100) : 8 }}%"></div></div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h3 class="font-bold text-gray-900 mb-4">Usage &amp; Limits</h3>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Staff users</dt><dd class="font-semibold">{{ $usage['staff'] }} / {{ $usage['staff_limit'] ?? '∞' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Customers</dt><dd class="font-semibold">{{ number_format($usage['customers']) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Designs</dt><dd class="font-semibold">{{ number_format($usage['designs']) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Trial started</dt><dd class="font-semibold">{{ $tenant->trial_started_at?->format('d M Y') ?? '—' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Approved</dt><dd class="font-semibold">{{ $tenant->approved_at?->format('d M Y') ?? 'Pending' }}</dd></div>
            </dl>
            @if($plan?->features)
                <h4 class="font-bold text-gray-900 mt-6 mb-3">Plan Features</h4>
                <ul class="space-y-2 text-sm text-gray-600">
                    @foreach((array) $plan->features as $feature)
                        <li><i class="fas fa-check text-amber-600 mr-2"></i>{{ is_array($feature) ? implode(', ', $feature) : $feature }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="xl:col-span-2 bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between gap-3">
                <h3 class="font-bold text-gray-900">Subscription Payments</h3>
                <span class="text-xs text-gray-500">Manual bank / cash payments recorded by platform owner</span>
            </div>
            <div class="table-wrap">
                <table class="w-full text-sm text-left">
                    <thead><tr><th class="px-5 py-3">Date</th><th class="px-5 py-3">Plan</th><th class="px-5 py-3 col-med">Method</th><th class="px-5 py-3 col-low">Period</th><th class="px-5 py-3 text-right">Amount</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($payments as $payment)
                            <tr>
                                <td class="px-5 py-3">{{ $payment->paid_at?->format('d M Y') }}</td>
                                <td class="px-5 py-3">{{ $payment->plan?->name ?? '—' }}</td>
                                <td class="px-5 py-3 col-med">{{ ucfirst($payment->payment_method) }}@if($payment->reference)<span class="block text-xs text-gray-400">{{ $payment->reference }}</span>@endif</td>
                                <td class="px-5 py-3 col-low">{{ $payment->period_started_at?->format('d M Y') }} – {{ $payment->period_ends_at?->format('d M Y') }}</td>
                                <td class="px-5 py-3 text-right font-semibold">{{ \App\Support\Money::format($payment->amount) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-8 text-center text-gray-500">No subscription payment recorded yet. Trial shops can upgrade through WhatsApp.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4">{{ $payments->links() }}</div>
        </div>
    </div>
</div>
@endsection
