@extends('layouts.master')

@section('title', 'Customer Ledger - ' . $customer->name)
@section('page_title', 'Customer Ledger & Statement')
@section('page_subtitle', $customer->name . ' — Debit/Credit History & Balance')

@section('content')
@php
    $currency = $activeBranch->currency_symbol ?? 'PKR';
@endphp

<div class="max-w-5xl mx-auto space-y-6">

    <!-- Top Action Bar -->
    <div class="bg-[#141418] text-white rounded-2xl p-6 border border-amber-500/20 flex flex-col sm:flex-row sm:items-center justify-between gap-4 no-print">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-widest text-amber-400">Customer Statement</span>
            <h2 class="text-2xl font-bold mt-0.5">{{ $customer->name }}</h2>
            <p class="text-xs text-gray-300 mt-1">{{ $customer->phone }} {{ $customer->whatsapp_number ? '• WA: ' . $customer->whatsapp_number : '' }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-amber-500 text-[#141418] text-xs font-bold hover:bg-amber-400 transition">
                <i class="fas fa-print mr-1.5"></i> Print Statement
            </button>
            <a href="{{ route('customers.workspace', $customer) }}" class="px-4 py-2 rounded-xl bg-white/10 text-gray-200 text-xs font-semibold hover:bg-white/20">
                Back to Customer Page
            </a>
        </div>
    </div>

    <!-- Print Header (Visible only on print) -->
    <div class="hidden print:block border-b-2 border-gray-800 pb-4 mb-4">
        <h1 class="text-2xl font-bold">{{ $activeBranch->name ?? 'Bespoke Tailor' }} — Customer Account Statement</h1>
        <p class="text-sm">{{ $customer->name }} | Phone: {{ $customer->phone }} | Printed: {{ now()->format('d M Y') }}</p>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm border-l-4 border-l-blue-500">
            <p class="text-xs font-semibold uppercase text-gray-500">Total Billed (Debit)</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">{{ \App\Support\Money::format($totalDebit) }}</p>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm border-l-4 border-l-emerald-500">
            <p class="text-xs font-semibold uppercase text-gray-500">Total Paid / Advances (Credit)</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ \App\Support\Money::format($totalCredit) }}</p>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm border-l-4 {{ $closingBalance > 0 ? 'border-l-red-500' : 'border-l-emerald-500' }}">
            <p class="text-xs font-semibold uppercase text-gray-500">Remaining Balance</p>
            <p class="text-2xl font-bold {{ $closingBalance > 0 ? 'text-red-600' : 'text-emerald-600' }} mt-1">
                {{ \App\Support\Money::format($closingBalance) }}
            </p>
        </div>
    </div>

    <!-- Ledger Table -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm table-wrap">
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Date</th>
                    <th class="px-5 py-3.5">Description</th>
                    <th class="px-5 py-3.5 col-med">Order / Ref</th>
                    <th class="px-5 py-3.5 text-right col-med">Debit (+)</th>
                    <th class="px-5 py-3.5 text-right col-med">Credit (-)</th>
                    <th class="px-5 py-3.5 text-right">Balance</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($entries as $entry)
                <tr>
                    <td class="px-5 py-3.5 text-gray-600">{{ \Carbon\Carbon::parse($entry->date)->format('d M Y') }}</td>
                    <td class="px-5 py-3.5">
                        <div class="font-semibold text-gray-900">{{ $entry->type }}</div>
                        <div class="text-xs text-gray-500">{{ $entry->notes }}</div>
                    </td>
                    <td class="px-5 py-3.5 font-mono text-xs text-gray-700 col-med">{{ $entry->ref }}</td>
                    <td class="px-5 py-3.5 text-right font-semibold text-gray-900 col-med">{{ $entry->debit > 0 ? \App\Support\Money::format($entry->debit) : '-' }}</td>
                    <td class="px-5 py-3.5 text-right font-semibold text-emerald-600 col-med">{{ $entry->credit > 0 ? \App\Support\Money::format($entry->credit) : '-' }}</td>
                    <td class="px-5 py-3.5 text-right font-bold {{ $entry->balance > 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ \App\Support\Money::format($entry->balance) }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-5 py-8 text-center text-gray-500">No ledger transactions found for this customer.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>
@endsection
