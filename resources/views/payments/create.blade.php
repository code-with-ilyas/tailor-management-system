@extends('layouts.master')

@section('title', 'Record Payment - Tailor Management System')
@section('page_title', 'Record Payment')
@section('page_subtitle', 'Receive payment from customer')

@section('content')

<div class="max-w-2xl mx-auto">
    
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        
        <!-- Form Header -->
        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-white">
            <div class="flex items-center gap-2">
                <i class="fas fa-credit-card text-blue-500 text-xl"></i>
                <h2 class="text-lg font-semibold text-gray-800">Payment Information</h2>
            </div>
        </div>
        
        <!-- Form Body -->
        <div class="p-6">
            <form action="{{ route('payments.store') }}" method="POST">
                @csrf
                {!! \App\Support\FormToken::field('payment-create') !!}
                
                <div class="space-y-4">
                    
                    <!-- Order Selection -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-shopping-cart mr-1 text-gray-400"></i> Select Order <span class="text-red-500">*</span>
                        </label>
                        <select name="order_id" id="order_id" 
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 @error('order_id') border-red-500 @enderror"
                                required>
                            <option value="">-- Select Order --</option>
                            @foreach($orders as $orderItem)
                            <option value="{{ $orderItem->id }}" 
                                    data-total="{{ $orderItem->total_amount }}"
                                    data-paid="{{ $orderItem->paid_amount }}"
                                    data-remaining="{{ $orderItem->remaining_amount }}"
                                    data-customer="{{ $orderItem->customer?->name ?? $orderItem->guest_name ?? 'Guest' }}"
                                    data-order="{{ $orderItem->order_number }}"
                                    {{ isset($order) && $order->id == $orderItem->id ? 'selected' : '' }}>
                                {{ $orderItem->order_number }} - {{ $orderItem->customer?->name ?? $orderItem->guest_name ?? 'Guest' }} 
                                (Due: {{ \App\Support\Money::format($orderItem->remaining_amount) }})
                            </option>
                            @endforeach
                        </select>
                        @error('order_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- Order Details Display -->
                    <div id="orderDetails" class="hidden p-4 bg-gray-50 rounded-lg">
                        <h4 class="font-semibold text-gray-800 mb-2">Order Details</h4>
                        <div class="grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <p class="text-gray-500">Order Number:</p>
                                <p class="font-medium" id="order_number">-</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Customer:</p>
                                <p class="font-medium" id="customer_name">-</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Total Amount:</p>
                                <p class="font-medium" id="total_amount">-</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Already Paid:</p>
                                <p class="font-medium text-green-600" id="paid_amount">-</p>
                            </div>
                            <div>
                                <p class="text-gray-500">Remaining Balance:</p>
                                <p class="font-medium text-red-600 text-lg" id="remaining_amount">-</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Payment Method -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-money-bill-wave mr-1 text-gray-400"></i> Payment Method <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-3 gap-3">
                            <label class="flex items-center justify-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50 payment-method-option">
                                <input type="radio" name="payment_method" value="cash" class="mr-2" checked>
                                <i class="fas fa-money-bill-wave text-green-600 mr-1"></i>
                                <span>Cash</span>
                            </label>
                            <label class="flex items-center justify-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50 payment-method-option">
                                <input type="radio" name="payment_method" value="card" class="mr-2">
                                <i class="fas fa-credit-card text-blue-600 mr-1"></i>
                                <span>Card</span>
                            </label>
                            <label class="flex items-center justify-center p-3 border rounded-lg cursor-pointer hover:bg-gray-50 payment-method-option">
                                <input type="radio" name="payment_method" value="online" class="mr-2">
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
                        <input type="number" name="amount" id="amount" step="0.01" 
                               value="{{ old('amount', $remainingAmount ?? '') }}"
                               placeholder="0.00"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 @error('amount') border-red-500 @enderror"
                               required>
                        <p class="text-xs text-gray-500 mt-1">Remaining due: <span id="maxAmount">{{ \App\Support\Money::format($remainingAmount ?? 0) }}</span></p>
                        <p class="text-xs text-emerald-600 mt-1 hidden" id="advanceHint"></p>
                        @error('amount')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- Payment Date -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-calendar-alt mr-1 text-gray-400"></i> Payment Date <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" 
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 @error('payment_date') border-red-500 @enderror"
                               required>
                        @error('payment_date')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- Transaction ID (for card/online) -->
                    <div id="transactionIdField" class="hidden">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-hashtag mr-1 text-gray-400"></i> Transaction ID / Reference Number
                        </label>
                        <input type="text" name="transaction_id" value="{{ old('transaction_id') }}"
                               placeholder="Enter transaction ID"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    </div>
                    
                    <!-- Notes -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-sticky-note mr-1 text-gray-400"></i> Notes
                        </label>
                        <textarea name="notes" rows="2" 
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">{{ old('notes') }}</textarea>
                    </div>
                    
                </div>
                
                <!-- Form Actions -->
                <div class="flex gap-3 pt-6 mt-6 border-t border-gray-200">
                    <button type="submit" 
                            class="bg-green-600 hover:bg-green-700 text-white px-6 py-2.5 rounded-lg font-medium transition duration-200 flex items-center gap-2">
                        <i class="fas fa-save"></i>
                        <span>Record Payment</span>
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
    // Order selection change handler
    document.getElementById('order_id').addEventListener('change', function() {
        let selectedOption = this.options[this.selectedIndex];
        let orderDetails = document.getElementById('orderDetails');
        
        if (this.value) {
            let total = parseFloat(selectedOption.getAttribute('data-total')) || 0;
            let paid = parseFloat(selectedOption.getAttribute('data-paid')) || 0;
            let remaining = parseFloat(selectedOption.getAttribute('data-remaining')) || 0;
            let customerName = selectedOption.getAttribute('data-customer') || '';
            let orderNumber = selectedOption.getAttribute('data-order') || '';
            
            orderDetails.classList.remove('hidden');
            document.getElementById('order_number').innerText = orderNumber;
            document.getElementById('customer_name').innerText = customerName;
            document.getElementById('total_amount').innerHTML = `Rs ${Math.round(total).toLocaleString('en-US')}`;
            document.getElementById('paid_amount').innerHTML = `Rs ${Math.round(paid).toLocaleString('en-US')}`;
            document.getElementById('remaining_amount').innerHTML = `Rs ${Math.round(remaining).toLocaleString('en-US')}`;
            document.getElementById('maxAmount').innerText = remaining.toFixed(2);
            document.getElementById('amount').value = remaining;
        } else {
            orderDetails.classList.add('hidden');
            document.getElementById('amount').value = '';
        }
    });
    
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
    
    // Overpayment is welcome: the extra is held as advance credit
    // (server enforces this too) — show a gentle hint, never a popup.
    document.getElementById('amount').addEventListener('input', function() {
        let max = parseFloat(document.getElementById('maxAmount').innerText) || 0;
        let value = parseFloat(this.value) || 0;
        let hint = document.getElementById('advanceHint');
        if (value > max && max > 0) {
            hint.textContent = 'Rs ' + Math.round(value - max).toLocaleString('en-US') + ' extra will be kept as advance credit for this customer.';
            hint.classList.remove('hidden');
        } else {
            hint.classList.add('hidden');
        }
    });
    
    // Trigger change event if order is pre-selected
    if (document.getElementById('order_id').value) {
        document.getElementById('order_id').dispatchEvent(new Event('change'));
    }
    
    // Trigger payment method change if card/online is pre-selected
    let selectedPayment = document.querySelector('input[name="payment_method"]:checked');
    if (selectedPayment && (selectedPayment.value === 'card' || selectedPayment.value === 'online')) {
        document.getElementById('transactionIdField').classList.remove('hidden');
    }
</script>

@endsection