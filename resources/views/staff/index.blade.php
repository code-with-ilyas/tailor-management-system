@extends('layouts.master')

@section('title', 'Staff, Attendance & Commissions - ' . ($activeBranch->name ?? 'Bespoke Tailor'))
@section('page_title', 'Tailor & Staff Management')
@section('page_subtitle', 'Daily check-in/out attendance, completed suits & commission/salary payouts')

@section('content')
@php $currency = $activeBranch->currency_symbol ?? 'PKR'; @endphp

<div class="space-y-6">

    <form method="GET" action="{{ route('staff.index') }}" data-live-search data-live-target="#staff-results" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <i class="fas fa-search absolute left-4 top-3.5 text-gray-400"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search staff by name, email or phone..." autocomplete="off" class="w-full pl-11 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>
            <select name="role" class="px-3 py-2.5 border border-gray-200 rounded-xl text-sm">
                <option value="">All Roles</option>
                @foreach(['admin' => 'Admin', 'manager' => 'Manager', 'receptionist' => 'Receptionist', 'cutting_master' => 'Cutting Master', 'tailor' => 'Tailor', 'accountant' => 'Accountant', 'cashier' => 'Cashier'] as $role => $label)
                    <option value="{{ $role }}" {{ request('role') === $role ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div id="staff-results">
        @include('staff._results')
    </div>

    <!-- Record Salary / Commission Payout -->
    @if($pendingPayouts->isNotEmpty())
    <div class="bg-amber-50 rounded-2xl border border-amber-200 shadow-sm table-wrap">
        <div class="px-6 py-4 border-b border-amber-200 flex justify-between items-center">
            <h3 class="font-bold text-amber-950">Pending Commissions ({{ $pendingPayouts->total() }})</h3>
            <span class="font-bold text-amber-900">{{ \App\Support\Money::format($pendingTotal ?? $pendingPayouts->sum('amount')) }}</span>
        </div>
        <table class="w-full text-sm text-left">
            <thead><tr><th class="px-5 py-3">Staff</th><th class="px-5 py-3">Order</th><th class="px-5 py-3 col-low">Suits</th><th class="px-5 py-3 text-right">Commission</th><th class="px-5 py-3 text-right">Action</th></tr></thead>
            <tbody class="divide-y divide-amber-100">
                @foreach($pendingPayouts as $p)
                <tr>
                    <td class="px-5 py-3 font-semibold text-gray-900">{{ $p->user->name ?? '-' }}</td>
                    <td class="px-5 py-3 text-gray-700">{{ $p->order?->order_number ?? '-' }}</td>
                    <td class="px-5 py-3 col-low">{{ $p->suits_completed }}</td>
                    <td class="px-5 py-3 text-right font-bold text-amber-900">{{ \App\Support\Money::format($p->amount) }}</td>
                    <td class="px-5 py-3 text-right">
                        <form action="{{ route('staff.payouts.mark-paid', $p) }}" method="POST" class="inline">@csrf<button type="submit" class="px-3 py-1.5 bg-emerald-600 text-white rounded-lg text-xs font-semibold">Mark Paid</button></form>
                        <a href="{{ route('staff.payouts.slip', ['payout' => $p, 'print' => 1]) }}" target="_blank" class="ml-2 text-amber-800 hover:underline text-xs font-semibold">Slip</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-5 py-3">{{ $pendingPayouts->links() }}</div>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h3 class="font-bold text-gray-900 mb-4">Record Salary / Commission Payout</h3>
            <form action="{{ route('staff.payout') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Staff Member *</label>
                    <select name="user_id" required class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                        @foreach($allStaff as $m)
                            <option value="{{ $m->id }}">{{ $m->name }} ({{ str_replace('_', ' ', $m->role) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Payout Type</label>
                        <select name="payout_type" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                            <option value="commission">Commission</option>
                            <option value="salary">Salary</option>
                            <option value="advance">Advance</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Suits Count</label>
                        <input type="number" name="suits_completed" value="0" min="0" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Amount ({{ $currency }}) *</label>
                        <input type="number" name="amount" step="0.01" required class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Date *</label>
                        <input type="date" name="payout_date" value="{{ $today }}" required class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Notes</label>
                    <input type="text" name="notes" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm" placeholder="Optional note...">
                </div>
                <button type="submit" class="w-full py-2.5 bg-[#141418] text-amber-400 font-bold rounded-xl text-sm hover:bg-gray-900">Save Payout</button>
            </form>
        </div>

        <div class="lg:col-span-7 bg-white rounded-2xl border border-gray-100 shadow-sm table-wrap">
            <div class="px-6 py-4 border-b border-gray-100 font-bold text-gray-900">Recent Payouts</div>
            <table class="w-full text-sm text-left">
                <thead>
                    <tr>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Staff</th>
                        <th class="px-5 py-3 col-med">Type</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($recentPayouts as $p)
                    <tr>
                        <td class="px-5 py-3 text-gray-600">{{ $p->payout_date?->format('d M Y') }}</td>
                        <td class="px-5 py-3 font-semibold text-gray-900">{{ $p->user->name ?? '-' }}</td>
                        <td class="px-5 py-3 capitalize col-med">{{ $p->payout_type }}@if($p->order)<div class="text-xs text-gray-500 normal-case">{{ $p->order->order_number }}</div>@endif</td>
                        <td class="px-5 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $p->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ ucfirst($p->status) }}</span>
                            <a href="{{ route('staff.payouts.slip', ['payout' => $p, 'print' => 1]) }}" target="_blank" class="ml-1 text-amber-700 hover:underline text-xs font-semibold">Slip</a>
                        </td>
                        <td class="px-5 py-3 text-right font-bold text-emerald-600">{{ \App\Support\Money::format($p->amount) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-5 py-8 text-center text-gray-500">No payouts recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="px-5 py-3">{{ $recentPayouts->links() }}</div>
        </div>
    </div>
</div>
@endsection
