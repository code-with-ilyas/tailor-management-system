@extends('layouts.master')

@section('title', 'Expenses & Daily Cash Closing - ' . ($activeBranch->name ?? 'Bespoke Tailor'))
@section('page_title', 'Expenses & Daily Cash Closing')
@section('page_subtitle', 'Track shop expenses and reconcile daily cash drawer')

@section('content')
@php $currency = $activeBranch->currency_symbol ?? 'PKR'; @endphp

<div class="space-y-6">
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">{{ session('error') }}</div>
    @endif

    <!-- Today's Cash Summary -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm border-l-4 border-l-emerald-500">
            <p class="text-xs uppercase font-semibold text-gray-500">Today Cash Received</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ \App\Support\Money::format($todayCashIn) }}</p>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm border-l-4 border-l-red-500">
            <p class="text-xs uppercase font-semibold text-gray-500">Today Cash Expenses</p>
            <p class="text-2xl font-bold text-red-600 mt-1">{{ \App\Support\Money::format($todayCashOut) }}</p>
        </div>
        <div class="bg-[#141418] text-white rounded-2xl p-5 border border-amber-500/30 shadow-sm">
            <p class="text-xs uppercase font-semibold text-amber-300">Filtered Total Expenses</p>
            <p class="text-2xl font-bold text-white mt-1">{{ \App\Support\Money::format($totalExpenses) }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Record Shop Expense -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h3 class="font-bold text-gray-900 mb-4">Record Shop Expense</h3>
            <form action="{{ route('expenses.store') }}" method="POST" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="title" placeholder="Expense Title *" required class="px-3.5 py-2 border rounded-xl text-sm">
                    <select name="category" class="px-3.5 py-2 border rounded-xl text-sm">
                        @foreach(['rent', 'electricity', 'salary', 'maintenance', 'supplies', 'other'] as $cat)
                            <option value="{{ $cat }}">{{ ucfirst($cat) }}</option>
                        @endforeach
                    </select>
                    <input type="number" name="amount" step="0.01" placeholder="Amount ({{ $currency }}) *" required class="px-3.5 py-2 border rounded-xl text-sm">
                    <input type="date" name="expense_date" value="{{ $today }}" required class="px-3.5 py-2 border rounded-xl text-sm">
                    <select name="payment_method" class="px-3.5 py-2 border rounded-xl text-sm">
                        <option value="cash">Cash</option>
                        <option value="bank">Bank Transfer</option>
                        <option value="card">Card</option>
                    </select>
                    <input type="text" name="notes" placeholder="Notes (Optional)" class="px-3.5 py-2 border rounded-xl text-sm">
                </div>
                <button type="submit" class="px-5 py-2.5 bg-[#141418] text-amber-400 font-bold rounded-xl text-sm">Save Expense</button>
            </form>
        </div>

        <!-- Daily Cash Closing Reconciliation -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h3 class="font-bold text-gray-900 mb-4">Daily Cash Closing Reconciliation</h3>
            <form action="{{ route('expenses.cash-closing') }}" method="POST" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Branch</label>
                        <select name="branch_id" class="w-full px-3 py-2 border rounded-xl text-sm">
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" {{ ($selectedBranch?->id ?? '') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Date</label>
                        <input type="date" name="closing_date" value="{{ $today }}" required class="w-full px-3 py-2 border rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Opening Cash</label>
                        <input type="number" name="opening_cash" step="0.01" value="0" required class="w-full px-3 py-2 border rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Actual Drawer Cash</label>
                        <input type="number" name="actual_cash" step="0.01" required class="w-full px-3 py-2 border rounded-xl text-sm">
                    </div>
                </div>
                <input type="text" name="notes" placeholder="Closing notes..." class="w-full px-3 py-2 border rounded-xl text-sm">
                <button type="submit" class="px-5 py-2.5 bg-amber-600 text-white font-bold rounded-xl text-sm hover:bg-amber-700">Close Today's Cash</button>
            </form>
        </div>
    </div>

    <!-- Expenses List -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Date</th>
                    <th class="px-5 py-3.5">Title &amp; Category</th>
                    <th class="px-5 py-3.5">Method</th>
                    <th class="px-5 py-3.5 text-right">Amount</th>
                    <th class="px-5 py-3.5 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($expenses as $exp)
                <tr>
                    <td class="px-5 py-3.5 text-gray-600">{{ $exp->expense_date?->format('d M Y') }}</td>
                    <td class="px-5 py-3.5">
                        <div class="font-semibold text-gray-900">{{ $exp->title }}</div>
                        <div class="text-xs text-gray-500 capitalize">{{ $exp->category }}</div>
                    </td>
                    <td class="px-5 py-3.5 capitalize">{{ $exp->payment_method }}</td>
                    <td class="px-5 py-3.5 text-right font-bold text-red-600">{{ \App\Support\Money::format($exp->amount) }}</td>
                    <td class="px-5 py-3.5 text-right">
                        <form action="{{ route('expenses.destroy', $exp) }}" method="POST" class="inline" onsubmit="return confirm('Delete expense?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-xs text-red-600 hover:underline">Delete</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-gray-500">No expenses recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $expenses->links() }}</div>
</div>
@endsection
