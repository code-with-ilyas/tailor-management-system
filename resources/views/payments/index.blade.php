@extends('layouts.master')

@section('title', 'Payments - Tailor Management System')
@section('page_title', 'Payments')
@section('page_subtitle', 'Manage all customer payments')

@section('content')

<div class="space-y-6">
    
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Payments</h1>
            <p class="text-sm text-gray-500 mt-1">View and manage all customer payments</p>
        </div>
        <a href="{{ route('payments.create') }}" 
           class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200">
            <i class="fas fa-plus"></i>
            <span>Record Payment</span>
        </a>
    </div>

    <!-- Success/Error Messages -->
    @if(session('success'))
    <div class="p-4 rounded-lg bg-green-50 border-l-4 border-green-500 text-green-700">
        <div class="flex items-center">
            <i class="fas fa-check-circle mr-2"></i>
            <span>{{ session('success') }}</span>
        </div>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 rounded-lg bg-red-50 border-l-4 border-red-500 text-red-700">
        <div class="flex items-center">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <span>{{ session('error') }}</span>
        </div>
    </div>
    @endif

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-blue-500">
            <p class="text-xs text-gray-500 uppercase">Total Payments</p>
            <p class="text-2xl font-bold text-gray-800">{{ $payments->total() }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-green-500">
            <p class="text-xs text-gray-500 uppercase">Total Amount</p>
            <p class="text-2xl font-bold text-green-600">PKR {{ number_format($payments->sum('amount'), 0) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-purple-500">
            <p class="text-xs text-gray-500 uppercase">This Month</p>
            <p class="text-2xl font-bold text-purple-600">
                PKR {{ number_format($payments->whereBetween('payment_date', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount'), 0) }}
            </p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-yellow-500">
            <p class="text-xs text-gray-500 uppercase">Average Payment</p>
            <p class="text-2xl font-bold text-yellow-600">
                PKR {{ number_format($payments->sum('amount') / max($payments->count(), 1), 0) }}
            </p>
        </div>
    </div>

    <!-- Payments Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">#</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Order #</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Customer</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Method</th>
                        <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Transaction ID</th>
                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($payments as $index => $payment)
                    <tr class="hover:bg-gray-50 transition-colors duration-200">
                        <td class="px-6 py-4 text-sm text-gray-500">
                            {{ $payments->firstItem() + $index }}
                        </td>
                        <td class="px-6 py-4">
                            <a href="{{ route('orders.show', $payment->order) }}" class="font-mono text-sm text-blue-600 hover:underline">
                                {{ $payment->order->order_number }}
                            </a>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 flex items-center justify-center">
                                    <span class="text-xs font-bold text-white">{{ substr($payment->customer->name, 0, 2) }}</span>
                                </div>
                                <span class="font-medium text-gray-800">{{ $payment->customer->name }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $payment->payment_date->format('d M Y') }}</td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium {{ $payment->payment_method_badge['color'] }}">
                                <i class="fas 
                                    {{ $payment->payment_method == 'cash' ? 'fa-money-bill-wave' : '' }}
                                    {{ $payment->payment_method == 'card' ? 'fa-credit-card' : '' }}
                                    {{ $payment->payment_method == 'online' ? 'fa-mobile-alt' : '' }} mr-1"></i>
                                {{ $payment->payment_method_badge['label'] }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right font-semibold text-green-600">PKR {{ number_format($payment->amount, 0) }}</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $payment->transaction_id ?? '-' }}</td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex justify-center gap-2">
                                <a href="{{ route('payments.show', $payment) }}" 
                                   class="text-blue-600 hover:text-blue-800 transition-colors" 
                                   title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('payments.edit', $payment) }}" 
                                   class="text-yellow-600 hover:text-yellow-800 transition-colors" 
                                   title="Edit Payment">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="{{ route('payments.destroy', $payment) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            class="text-red-600 hover:text-red-800 transition-colors" 
                                            title="Delete Payment"
                                            onclick="return confirm('Delete this payment record?')">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <i class="fas fa-credit-card text-5xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500">No payments recorded yet</p>
                                <p class="text-sm text-gray-400 mt-1">Click "Record Payment" to add a payment</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Pagination -->
    <div class="mt-4">
        {{ $payments->links() }}
    </div>
    
</div>

@endsection