@extends('layouts.master')

@section('title', 'Daily Cash Closing - ' . ($selectedBranch->name ?? $activeBranch->name ?? 'Bespoke Tailor'))
@section('page_title', 'Daily Cash Closing')
@section('page_subtitle', 'Branch-wise drawer reconciliation: opening + cash received - cash expenses')

@section('content')
<div class="space-y-6">
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">{{ session('error') }}</div>
    @endif

    <form method="GET" action="{{ route('cash-closing.index') }}" data-auto-submit class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">Branch</label>
            <select name="branch_id" class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm">
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" {{ ($selectedBranch?->id ?? '') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}{{ $branch->is_main ? ' (Main)' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">Closing Date</label>
            <input type="date" name="closing_date" value="{{ $closingDate }}" class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm">
        </div>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm border-l-4 border-l-emerald-500">
            <p class="text-xs uppercase font-semibold text-gray-500">Cash Received ({{ \Carbon\Carbon::parse($closingDate)->format('d M Y') }})</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ \App\Support\Money::format($todayCashIn) }}</p>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm border-l-4 border-l-red-500">
            <p class="text-xs uppercase font-semibold text-gray-500">Cash Expenses</p>
            <p class="text-2xl font-bold text-red-600 mt-1">{{ \App\Support\Money::format($todayCashOut) }}</p>
        </div>
        <div class="bg-[#141418] text-white rounded-2xl p-5 border border-amber-500/30 shadow-sm">
            <p class="text-xs uppercase font-semibold text-amber-300">Net Cash Movement</p>
            <p class="text-2xl font-bold text-white mt-1">{{ \App\Support\Money::format($netCash) }}</p>
            <p class="text-xs text-gray-300 mt-1">Expected drawer = Opening + {{ \App\Support\Money::format($netCash) }}</p>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
        <h3 class="font-bold text-gray-900 mb-4">Close Cash Drawer — {{ $selectedBranch?->name }}</h3>
        @if($alreadyClosed)
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm">Cash closing for this branch and date is already saved. One closing per branch per day is allowed.</div>
        @else
        <form action="{{ route('expenses.cash-closing') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            @csrf
            <input type="hidden" name="branch_id" value="{{ $selectedBranch?->id }}">
            <div>
                <label class="block text-xs text-gray-500 mb-1">Date</label>
                <input type="date" name="closing_date" value="{{ $closingDate }}" required class="w-full px-3 py-2 border rounded-xl text-sm">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Opening Cash (Rs)</label>
                <input type="number" name="opening_cash" step="0.01" value="{{ old('opening_cash', 0) }}" required class="w-full px-3 py-2 border rounded-xl text-sm">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Actual Drawer Cash (Rs)</label>
                <input type="number" name="actual_cash" step="0.01" value="{{ old('actual_cash') }}" required class="w-full px-3 py-2 border rounded-xl text-sm">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Notes</label>
                <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Closing notes..." class="w-full px-3 py-2 border rounded-xl text-sm">
            </div>
            <button type="submit" class="px-5 py-2.5 bg-[#141418] text-amber-400 font-bold rounded-xl text-sm">Save Closing</button>
        </form>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
        <div class="px-6 py-4 border-b border-gray-100 font-bold text-gray-900">Closing History — {{ $selectedBranch?->name }}</div>
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Date</th>
                    <th class="px-5 py-3.5">Branch</th>
                    <th class="px-5 py-3.5 text-right">Opening</th>
                    <th class="px-5 py-3.5 text-right">Cash In</th>
                    <th class="px-5 py-3.5 text-right">Cash Out</th>
                    <th class="px-5 py-3.5 text-right">Expected</th>
                    <th class="px-5 py-3.5 text-right">Actual</th>
                    <th class="px-5 py-3.5 text-right">Variance</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($closings as $c)
                <tr>
                    <td class="px-5 py-3.5 font-semibold">{{ $c->closing_date?->format('d M Y') }}</td>
                    <td class="px-5 py-3.5">{{ $c->branch?->name ?? '-' }}</td>
                    <td class="px-5 py-3.5 text-right">{{ \App\Support\Money::format($c->opening_cash) }}</td>
                    <td class="px-5 py-3.5 text-right text-emerald-600">{{ \App\Support\Money::format($c->cash_received) }}</td>
                    <td class="px-5 py-3.5 text-right text-red-600">{{ \App\Support\Money::format($c->cash_expenses) }}</td>
                    <td class="px-5 py-3.5 text-right font-semibold">{{ \App\Support\Money::format($c->expected_closing) }}</td>
                    <td class="px-5 py-3.5 text-right font-bold">{{ \App\Support\Money::format($c->actual_cash) }}</td>
                    <td class="px-5 py-3.5 text-right font-bold {{ $c->difference < 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ \App\Support\Money::format($c->difference) }}</td>
                </tr>
                @empty
                <tr><td colspan="8" class="px-5 py-8 text-center text-gray-500">No cash closings recorded yet for this branch.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $closings->links() }}</div>
</div>
@endsection
