@extends('layouts.master')

@section('title', 'Staff Payouts & Commissions - ' . ($activeBranch->name ?? 'Bespoke Tailor'))
@section('page_title', 'Staff Payouts & Commissions')
@section('page_subtitle', 'Record salaries, per-suit commissions & advances')

@section('content')
@php $currency = $activeBranch->currency_symbol ?? 'PKR'; @endphp
<div class="space-y-6">
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
        <h3 class="font-bold text-gray-900 mb-4">Record New Payout</h3>
        <form action="{{ route('staff.payout') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Staff *</label>
                <select name="user_id" required class="w-full px-3 py-2 border rounded-xl text-sm">
                    @foreach($staff as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Type</label>
                <select name="payout_type" class="w-full px-3 py-2 border rounded-xl text-sm">
                    <option value="commission">Commission</option>
                    <option value="salary">Salary</option>
                    <option value="advance">Advance</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Suits Count</label>
                <input type="number" name="suits_completed" value="0" min="0" class="w-full px-3 py-2 border rounded-xl text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Amount ({{ $currency }}) *</label>
                <input type="number" name="amount" step="0.01" required class="w-full px-3 py-2 border rounded-xl text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Date *</label>
                <input type="date" name="payout_date" value="{{ date('Y-m-d') }}" required class="w-full px-3 py-2 border rounded-xl text-sm">
            </div>
            <button type="submit" class="px-4 py-2.5 bg-[#141418] text-amber-400 font-bold rounded-xl text-sm">Save Payout</button>
        </form>
    </div>

    <form method="GET" action="{{ route('staff.payouts') }}" data-live-search data-live-target="#staff-payout-results" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <i class="fas fa-search absolute left-4 top-3.5 text-gray-400"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search by staff, order number or payout type..." autocomplete="off" class="w-full pl-11 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>
            <select name="status" class="px-3 py-2.5 border border-gray-200 rounded-xl text-sm">
                <option value="">All Statuses</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
            </select>
        </div>
    </form>

    <div id="staff-payout-results">
        @include('staff._payout_results')
    </div>
</div>
@endsection
