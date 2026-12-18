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

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Date</th>
                    <th class="px-5 py-3.5">Staff Member</th>
                    <th class="px-5 py-3.5">Type</th>
                    <th class="px-5 py-3.5">Suits</th>
                    <th class="px-5 py-3.5 text-right">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($payouts as $p)
                <tr>
                    <td class="px-5 py-3.5 text-gray-600">{{ $p->payout_date?->format('d M Y') }}</td>
                    <td class="px-5 py-3.5 font-semibold text-gray-900">{{ $p->user->name ?? '-' }}</td>
                    <td class="px-5 py-3.5 capitalize">{{ $p->payout_type }}</td>
                    <td class="px-5 py-3.5">{{ $p->suits_completed }}</td>
                    <td class="px-5 py-3.5 text-right font-bold text-emerald-600">{{ $currency }} {{ number_format($p->amount, 0) }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-gray-500">No payouts recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $payouts->links() }}</div>
</div>
@endsection
