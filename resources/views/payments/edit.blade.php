@extends('layouts.master')

@section('title', 'Edit Payment - Tailor Management System')
@section('page_title', 'Edit Payment')
@section('page_subtitle', 'Update payment record')

@section('content')

<div class="max-w-2xl mx-auto">
    
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        
        <!-- Form Header -->
        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-white">
            <div class="flex items-center gap-2">
                <i class="fas fa-edit text-yellow-500 text-xl"></i>
                <h2 class="text-lg font-semibold text-gray-800">Edit Payment</h2>
                <span class="px-2 py-0.5 text-xs rounded-full bg-gray-200 text-gray-700">
                    ID: {{ $payment->id }}
                </span>
            </div>
        </div>
        
        <!-- Form Body -->
        <div class="p-6">
            <form action="{{ route('payments.update', $payment) }}" method="POST">
                @csrf
                @method('PUT')
                
                <div class="space-y-4">
                    
                    <!-- Order Information (Read-only) -->
                    <div class="p-4 bg-gray-50 rounded-lg">
                        <h4 class="font-semibold text-gray-800 mb-2">Order Information</h4>
                        <div class="grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <p class="text-gray-500">Order Number:</p>
                                <p class="font-medium">
                                    <a href="{{ route('orders.show', $payment->order) }}" class="text-blue-600 hover:underline">
                                        {{ $payment->order->order_number }}
                                    </a>
                                </p>
                            </div>
                            <div>
                                <p class="text-gray-500">Customer:</p>
                                <p class="font-medium">{{ $payment->customer->name }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Total Amount:</p>
                                <p class="font-medium">{{ \App\Support\Money::format($payment->order->total_amount) }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Total Paid:</p>
                                <p class="font-medium text-green-600">{{ \App\Support\Money::format($payment->order->paid_amount) }}</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Remaining Balance:</p>
                                <p class="font-medium text-red-600">{{ \App\Support\Money::format($payment->order->remaining_amount) }}</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Payment Method -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-money-bill-wave mr-1 text-gray-400"></i> Payment Method <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-3 gap-3">
                            <label class="flex items-center justify-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50">
                                <input type="radio" name="payment_method" value="cash" class="mr-2" {{ $payment->payment_method == 'cash' ? 'checked' : '' }}>
                                <i class="fas fa-money-bill-wave text-green-600 mr-1"></i>
                                <span>Cash</span>
                            </label>
                            <label class="flex items-center justify-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50">
                                <input type="radio" name="payment_method" value="card" class="mr-2" {{ $payment->payment_method == 'card' ? 'checked' : '' }}>
                                <i class="fas fa-credit-card text-blue-600 mr-1"></i>
                                <span>Card</span>
                            </label>
                            <label class="flex items-center justify-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50">
                                <input type="radio" name="payment_method" value="online" class="mr-2" {{ $payment->payment_method == 'online' ? 'checked' : '' }}>
                                <i class="fas fa-mobile-alt text-purple-600 mr-1"></i>
                                <span>Online</span>
                            </label>
                        </div>
                        @error('payment_method')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- Amount -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-dollar-sign mr-1 text-gray-400"></i> Amount (Rs) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="amount" step="0.01" value="{{ old('amount', $payment->amount) }}"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 @error('amount') border-red-500 @enderror"
                               required>
                        <p class="text-xs text-gray-500 mt-1">Note: Changing amount will affect order balance</p>
                        @error('amount')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- Payment Date -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-calendar-alt mr-1 text-gray-400"></i> Payment Date <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="payment_date" value="{{ old('payment_date', $payment->payment_date->format('Y-m-d')) }}" 
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 @error('payment_date') border-red-500 @enderror"
                               required>
                        @error('payment_date')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- Transaction ID -->
                    <div id="transactionIdField" class="{{ $payment->payment_method == 'cash' ? 'hidden' : '' }}">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-hashtag mr-1 text-gray-400"></i> Transaction ID / Reference Number
                        </label>
                        <input type="text" name="transaction_id" value="{{ old('transaction_id', $payment->transaction_id) }}"
                               placeholder="Enter transaction ID"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    </div>
                    
                    <!-- Notes -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-sticky-note mr-1 text-gray-400"></i> Notes
                        </label>
                        <textarea name="notes" rows="2" 
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">{{ old('notes', $payment->notes) }}</textarea>
                    </div>
                    
                </div>
                
                <!-- Form Actions -->
                <div class="flex gap-3 pt-6 mt-6 border-t border-gray-200">
                    <button type="submit" 
                            class="bg-yellow-600 hover:bg-yellow-700 text-white px-6 py-2.5 rounded-lg font-medium transition duration-200 flex items-center gap-2">
                        <i class="fas fa-save"></i>
                        <span>Update Payment</span>
                    </button>
                    <a href="{{ route('payments.index') }}" 
                       class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2.5 rounded-lg font-medium transition duration-200 flex items-center gap-2">
                        <i class="fas fa-times"></i>
                        <span>Cancel</span>
                    </a>
                </div>
                
            </form>
        </div>
        
    </div>
    
</div>

<script>
    // Payment method change handler for transaction ID field
    document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
        radio.addEventListener('change', function() {
            let transactionField = document.getElementById('transactionIdField');
            if (this.value === 'card' || this.value === 'online') {
                transactionField.classList.remove('hidden');
            } else {
                transactionField.classList.add('hidden');
            }
        });
    });
</script>

@endsection