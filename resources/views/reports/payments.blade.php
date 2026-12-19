@extends('layouts.master')

@section('title', 'Payments Report - Bespoke Tailor')
@section('page_title', 'Payments Report')
@section('page_subtitle', 'Customer payments by date range and branch')

@section('content')
<div class="space-y-6">
    @include('reports._filters', ['action' => route('reports.payments'), 'exportRoute' => 'reports.payments.export'])

    <div class="hidden print:block">
        <h2 class="text-xl font-bold">Payments Report</h2>
        <p class="text-sm">{{ $branch?->name ?? 'All Branches' }} · {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} – {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}</p>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-blue-500"><p class="text-xs text-gray-500 uppercase">Payments</p><p class="text-2xl font-bold text-gray-800">{{ $summary['total_payments'] }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-green-500"><p class="text-xs text-gray-500 uppercase">Total</p><p class="text-2xl font-bold text-green-600">{{ \App\Support\Money::format($summary['total_amount']) }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-yellow-500"><p class="text-xs text-gray-500 uppercase">Cash</p><p class="text-2xl font-bold text-yellow-600">{{ \App\Support\Money::format($summary['cash_amount']) }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-teal-500"><p class="text-xs text-gray-500 uppercase">Bank</p><p class="text-2xl font-bold text-teal-600">{{ \App\Support\Money::format($summary['bank_amount']) }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-purple-500"><p class="text-xs text-gray-500 uppercase">Card</p><p class="text-2xl font-bold text-purple-600">{{ \App\Support\Money::format($summary['card_amount']) }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-indigo-500"><p class="text-xs text-gray-500 uppercase">Online</p><p class="text-2xl font-bold text-indigo-600">{{ \App\Support\Money::format($summary['online_amount']) }}</p></div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="table-wrap">
            <table class="w-full text-sm">
                <thead class="bg-gray-50"><tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500">Date</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500">Customer</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 col-med">Order #</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 col-low">Branch</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 col-med">Method</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500">Amount</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 col-low">Transaction</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($payments as $payment)
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3">{{ $payment->payment_date?->format('d M Y') }}</td>
                        <td class="px-5 py-3">{{ $payment->customer?->name ?? '-' }}</td>
                        <td class="px-5 py-3 font-mono col-med">@if($payment->order)<a href="{{ route('orders.show', $payment->order) }}" class="text-amber-700 hover:underline">{{ $payment->order->order_number }}</a>@else - @endif</td>
                        <td class="px-5 py-3 col-low">{{ $payment->branch?->name ?? '-' }}</td>
                        <td class="px-5 py-3 capitalize col-med">{{ $payment->payment_method }}</td>
                        <td class="px-5 py-3 text-right font-semibold text-green-600">{{ \App\Support\Money::format($payment->amount) }}</td>
                        <td class="px-5 py-3 col-low cell-truncate">{{ $payment->transaction_id ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="px-5 py-12 text-center text-gray-500">No payments found for this period</td></tr>
                    @endforelse
                </tbody>
                <tfoot class="bg-gray-50 font-bold"><tr>
                    <td colspan="5" class="px-5 py-3 text-right">Total</td>
                    <td class="px-5 py-3 text-right">{{ \App\Support\Money::format($summary['total_amount']) }}</td>
                    <td></td>
                </tr></tfoot>
            </table>
        </div>
    </div>
    <div class="no-print">{{ $payments->links() }}</div>
</div>
@endsection
