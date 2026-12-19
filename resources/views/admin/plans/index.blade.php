@extends('layouts.master')

@section('title', 'SaaS Plans - Bespoke Tailor')
@section('page_title', 'SaaS Plans & Limits')
@section('page_subtitle', 'Plan limits are enforced live: branches, users, monthly orders and features')

@section('content')
<div class="space-y-6">
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">{{ session('error') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        @foreach($plans as $plan)
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-start justify-between">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">{{ $plan->name }}</h3>
                    <p class="text-xs text-gray-500">{{ $plan->tenants_count }} shop(s) on this plan</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-[#141418] text-amber-400 text-sm font-bold">{{ \App\Support\Money::format($plan->price) }} / {{ $plan->billing_days ?? 30 }} days</span>
            </div>
            <ul class="mt-4 space-y-1.5 text-sm text-gray-700">
                <li><i class="fas fa-store text-amber-600 mr-2"></i>Branches: <b>{{ $plan->limitLabel($plan->branch_limit) }}</b></li>
                <li><i class="fas fa-users text-amber-600 mr-2"></i>Users: <b>{{ $plan->limitLabel($plan->user_limit) }}</b></li>
                <li><i class="fas fa-receipt text-amber-600 mr-2"></i>Orders / month: <b>{{ $plan->limitLabel($plan->monthly_order_limit) }}</b></li>
            </ul>
            <div class="mt-4 flex flex-wrap gap-1.5">
                @foreach(\App\Models\Plan::FEATURES as $key => $label)
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $plan->hasFeature($key) ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-400 line-through' }}">{{ $label }}</span>
                @endforeach
            </div>
            <details class="mt-5">
                <summary class="text-xs font-semibold text-amber-700 cursor-pointer">Edit plan</summary>
                <form action="{{ route('admin.plans.update', $plan) }}" method="POST" class="mt-3 space-y-3">
                    @csrf @method('PUT')
                    @include('admin.plans._form', ['plan' => $plan])
                    <button class="w-full px-4 py-2 rounded-lg bg-[#141418] text-amber-400 text-sm font-semibold">Save Plan</button>
                </form>
                <form action="{{ route('admin.plans.destroy', $plan) }}" method="POST" class="mt-2" onsubmit="return confirm('Delete this plan?')">
                    @csrf @method('DELETE')
                    <button class="w-full px-4 py-2 rounded-lg bg-red-50 text-red-600 text-sm font-semibold">Delete Plan</button>
                </form>
            </details>
        </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h3 class="font-bold text-gray-900 mb-4">Create New Plan</h3>
            <form action="{{ route('admin.plans.store') }}" method="POST" class="space-y-3">
                @csrf
                @include('admin.plans._form', ['plan' => null])
                <button class="w-full px-4 py-2 rounded-lg bg-[#141418] text-amber-400 text-sm font-semibold">Create Plan</button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 font-bold text-gray-900">Assign Plans to Shops</div>
            <table class="w-full text-sm">
                <thead><tr><th class="px-5 py-3 text-left">Shop</th><th class="px-5 py-3 text-left">Current Plan</th><th class="px-5 py-3 text-right">Assign</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($tenants as $tenant)
                    <tr>
                        <td class="px-5 py-3 font-semibold text-gray-900">{{ $tenant->name }}</td>
                        <td class="px-5 py-3">{{ $tenant->plan?->name ?? '—' }}</td>
                        <td class="px-5 py-3 text-right">
                            <form action="{{ route('admin.tenants.plan', $tenant) }}" method="POST" class="inline-flex gap-2">
                                @csrf
                                <select name="plan_id" class="rounded-lg border-gray-300 text-xs">
                                    @foreach($plans as $p)
                                        <option value="{{ $p->id }}" {{ $tenant->plan_id === $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                                    @endforeach
                                </select>
                                <button class="px-3 py-1.5 rounded-lg bg-[#141418] text-amber-400 text-xs font-semibold">Save</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="px-5 py-8 text-center text-gray-500">No shops yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
