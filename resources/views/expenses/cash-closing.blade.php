@extends('layouts.master')

@section('title', 'Daily Cash Closing - ' . ($activeBranch->name ?? 'Bespoke Tailor'))
@section('page_title', 'Daily Cash Closing Reconciliation')
@section('page_subtitle', 'Reconcile opening cash, cash received & cash expenses')

@section('content')
@php $currency = $activeBranch->currency_symbol ?? 'PKR'; @endphp
<div class="space-y-6">
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm border-l-4 border-l-emerald-500">
            <p class="text-xs uppercase font-semibold text-gray-500">Today Cash Received</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $currency }} {{ number_format($todayCashIn, 0) }}</p>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm border-l-4 border-l-red-500">
            <p class="text-xs uppercase font-semibold text-gray-500">Today Cash Expenses</p>
            <p class="text-2xl font-bold text-red-600 mt-1">{{ $currency }} {{ number_format($todayCashOut, 0) }}</p>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
        <h3 class="font-bold text-gray-900 mb-4">Close Cash Drawer</h3>
        <form action="{{ route('expenses.cash-closing') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            @csrf
            <div>
                <label class="block text-xs text-gray-500 mb-1">Date</label>
                <input type="date" name="closing_date" value="{{ $today }}" required class="w-full px-3 py-2 border rounded-xl text-sm">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Opening Cash</label>
                <input type="number" name="opening_cash" step="0.01" value="0" required class="w-full px-3 py-2 border rounded-xl text-sm">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Actual Cash</label>
                <input type="number" name="actual_cash" step="0.01" required class="w-full px-3 py-2 border rounded-xl text-sm">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Notes</label>
                <input type="text" name="notes" placeholder="Closing notes..." class="w-full px-3 py-2 border rounded-xl text-sm">
            </div>
            <button type="submit" class="px-5 py-2.5 bg-[#141418] text-amber-400 font-bold rounded-xl text-sm">Save Closing</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Date</th>
                    <th class="px-5 py-3.5 text-right">Opening</th>
                    <th class="px-5 py-3.5 text-right">Cash In</th>
                    <th class="px-5 py-3.5 text-right">Cash Out</th>
                    <th class="px-5 py-3.5 text-right">Expected</th>
                    <th class="px-5 py-3.5 text-right">Actual</th>
                    <th class="px-5 py-3.5 text-right">Diff</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($closings as $c)
                <tr>
                    <td class="px-5 py-3.5 font-semibold">{{ $c->closing_date?->format('d M Y') }}</td>
                    <td class="px-5 py-3.5 text-right">{{ $currency }} {{ number_format($c->opening_cash, 0) }}</td>
                    <td class="px-5 py-3.5 text-right text-emerald-600">{{ $currency }} {{ number_format($c->cash_received, 0) }}</td>
                    <td class="px-5 py-3.5 text-right text-red-600">{{ $currency }} {{ number_format($c->cash_expenses, 0) }}</td>
                    <td class="px-5 py-3.5 text-right font-semibold">{{ $currency }} {{ number_format($c->expected_closing, 0) }}</td>
                    <td class="px-5 py-3.5 text-right font-bold">{{ $currency }} {{ number_format($c->actual_cash, 0) }}</td>
                    <td class="px-5 py-3.5 text-right font-bold {{ $c->difference < 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ $currency }} {{ number_format($c->difference, 0) }}</td>
                </tr>
                @empty
                <tr><td colspan="7" class="px-5 py-8 text-center text-gray-500">No cash closings recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $closings->links() }}</div>
</div>
@endsection
