@extends('layouts.master')

@section('title', 'Payment Report - Tailor Management System')
@section('page_title', 'Payment Report')
@section('page_subtitle', 'View all payment transactions')

@section('content')

<div class="space-y-6">
    
    <!-- Filter Form -->
    <div class="bg-white rounded-xl shadow-lg p-4">
        <form method="GET" action="{{ route('reports.payments') }}" class="flex flex-wrap gap-4 items-end">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="border rounded-lg px-3 py-2">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="border rounded-lg px-3 py-2">
            </div>
            <div>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg">Filter</button>
                <a href="{{ route('reports.payments') }}" class="bg-gray-500 text-white px-4 py-2 rounded-lg ml-2">Reset</a>
            </div>
        </form>
    </div>
    
    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-blue-500">
            <p class="text-xs text-gray-500 uppercase">Total Payments</p>
            <p class="text-2xl font-bold text-gray-800">{{ $summary['total_payments'] }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-green-500">
            <p class="text-xs text-gray-500 uppercase">Total Amount</p>
            <p class="text-2xl font-bold text-green-600">PKR {{ number_format($summary['total_amount'], 0) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-yellow-500">
            <p class="text-xs text-gray-500 uppercase">Cash</p>
            <p class="text-2xl font-bold text-yellow-600">PKR {{ number_format($summary['cash_amount'], 0) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-purple-500">
            <p class="text-xs text-gray-500 uppercase">Card</p>
            <p class="text-2xl font-bold text-purple-600">PKR {{ number_format($summary['card_amount'], 0) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-indigo-500">
            <p class="text-xs text-gray-500 uppercase">Online</p>
            <p class="text-2xl font-bold text-indigo-600">PKR {{ number_format($summary['online_amount'], 0) }}</p>
        </div>
    </div>
    
    <!-- Payments Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Order #</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Customer</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Method</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Transaction ID</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($payments as $payment)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-3 font-mono text-sm">
                            <a href="{{ route('orders.show', $payment->order) }}" class="text-blue-600 hover:underline">
                                {{ $payment->order->order_number }}
                            </a>
                        </td>
                        <td class="px-6 py-3">{{ $payment->customer->name }}</td>
                        <td class="px-6 py-3">{{ $payment->payment_date->format('d M Y') }}</td>
                        <td class="px-6 py-3">
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium {{ $payment->payment_method_badge['color'] }}">
                                <i class="fas 
                                    {{ $payment->payment_method == 'cash' ? 'fa-money-bill-wave' : '' }}
                                    {{ $payment->payment_method == 'card' ? 'fa-credit-card' : '' }}
                                    {{ $payment->payment_method == 'online' ? 'fa-mobile-alt' : '' }} mr-1"></i>
                                {{ $payment->payment_method_badge['label'] }}
                            </span>
                        </td>
                        <td class="px-6 py-3 text-right font-semibold text-green-600">PKR {{ number_format($payment->amount, 0) }}</td>
                        <td class="px-6 py-3 text-sm">{{ $payment->transaction_id ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                            No payments found for this period
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    
    {{ $payments->links() }}
    
</div>

@endsection