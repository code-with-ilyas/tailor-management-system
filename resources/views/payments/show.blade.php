@extends('layouts.master')

@section('title', 'Payment Receipt - Tailor Management System')
@section('page_title', 'Payment Receipt')
@section('page_subtitle', 'Receipt ' . $payment->receipt_number)

@section('content')

<div class="max-w-2xl mx-auto">
    
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        
        <!-- Header -->
        <div class="px-6 py-5 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-white">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-16 h-16 rounded-xl bg-gradient-to-r from-green-500 to-emerald-600 flex items-center justify-center">
                        <i class="fas fa-receipt text-3xl text-white/80"></i>
                    </div>
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">Payment Receipt</h2>
                        <p class="text-sm text-gray-500">Receipt: {{ $payment->receipt_number }}</p>
                    </div>
                </div>
                <div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                        <i class="fas fa-check-circle mr-1"></i> Completed
                    </span>
                </div>
            </div>
        </div>
        
        <div class="p-6">
            
            <!-- Payment Details -->
            <div class="grid grid-cols-2 gap-4 mb-6 p-4 bg-gray-50 rounded-lg">
                <div>
                    <p class="text-xs text-gray-500 uppercase">Order Number</p>
                    <p class="font-semibold text-gray-800">
                        <a href="{{ route('orders.show', $payment->order) }}" class="text-blue-600 hover:underline">
                            {{ $payment->order->order_number }}
                        </a>
                    </p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase">Customer</p>
                    <p class="font-semibold text-gray-800">{{ $payment->customer->name }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase">Payment Date</p>
                    <p class="font-semibold text-gray-800">{{ $payment->payment_date->format('d M Y') }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase">Payment Method</p>
                    <p class="font-semibold text-gray-800">
                        <i class="fas 
                            {{ $payment->payment_method == 'cash' ? 'fa-money-bill-wave text-green-600' : '' }}
                            {{ $payment->payment_method == 'card' ? 'fa-credit-card text-blue-600' : '' }}
                            {{ $payment->payment_method == 'online' ? 'fa-mobile-alt text-purple-600' : '' }} mr-1"></i>
                        {{ ucfirst($payment->payment_method) }}
                    </p>
                </div>
                <div class="col-span-2">
                    <p class="text-xs text-gray-500 uppercase">Amount</p>
                    <p class="text-3xl font-bold text-green-600">{{ \App\Support\Money::format($payment->amount) }}</p>
                </div>
                @if($payment->transaction_id)
                <div class="col-span-2">
                    <p class="text-xs text-gray-500 uppercase">Transaction ID</p>
                    <p class="font-mono text-sm text-gray-600">{{ $payment->transaction_id }}</p>
                </div>
                @endif
            </div>
            
            <!-- Order Balance After Payment -->
            <div class="mb-6 p-4 bg-blue-50 rounded-lg">
                <h4 class="font-semibold text-gray-800 mb-2">Order Balance Summary</h4>
                <div class="space-y-2">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Order Total:</span>
                        <span class="font-semibold">{{ \App\Support\Money::format($payment->order->total_amount) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Total Paid:</span>
                        <span class="font-semibold text-green-600">{{ \App\Support\Money::format($payment->order->paid_amount) }}</span>
                    </div>
                    <div class="flex justify-between pt-2 border-t">
                        <span class="text-gray-600">Remaining Balance:</span>
                        <span class="font-semibold text-red-600">{{ \App\Support\Money::format($payment->order->remaining_amount) }}</span>
                    </div>
                </div>
            </div>
            
            <!-- Notes -->
            @if($payment->notes)
            <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                <p class="text-xs text-gray-500 uppercase">Notes</p>
                <p class="mt-1 text-gray-700">{{ $payment->notes }}</p>
            </div>
            @endif
            
            <!-- Payment Information -->
            <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-gray-500">Recorded By:</p>
                        <p class="font-medium">{{ $payment->creator->name ?? 'System' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Recorded At:</p>
                        <p class="font-medium">{{ $payment->created_at->format('d M Y, h:i A') }}</p>
                    </div>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="flex flex-wrap gap-3 pt-4 border-t">
                <a href="{{ route('payments.edit', $payment) }}" 
                   class="inline-flex items-center gap-2 bg-yellow-600 hover:bg-yellow-700 text-white px-5 py-2.5 rounded-lg transition">
                    <i class="fas fa-edit"></i>
                    <span>Edit Payment</span>
                </a>
                <a href="{{ route('payments.index') }}" 
                   class="inline-flex items-center gap-2 bg-gray-500 hover:bg-gray-600 text-white px-5 py-2.5 rounded-lg transition">
                    <i class="fas fa-arrow-left"></i>
                    <span>Back to Payments</span>
                </a>
                <a href="{{ route('payments.receipt', ['payment' => $payment, 'print' => 1]) }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 bg-[#141418] hover:bg-black text-amber-400 px-5 py-2.5 rounded-lg transition">
                    <i class="fas fa-print"></i>
                    <span>Print Receipt</span>
                </a>
            </div>
            
        </div>
    </div>
    
</div>

@endsection