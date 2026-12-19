@extends('layouts.ecommerce')

@section('title', 'Checkout - ' . ($activeBranch->name ?? 'Bespoke Tailor'))

@section('content')
@php
    $currency = $activeBranch->currency_symbol ?? 'PKR';
@endphp

<div class="bg-[#141418] text-white rounded-3xl p-6 sm:p-8 mb-8 border border-amber-500/20 flex items-center justify-between">
    <div>
        <span class="text-xs font-bold uppercase tracking-widest text-amber-400">Complete Your Order</span>
        <h1 class="text-2xl sm:text-3xl font-bold mt-1">Bespoke Checkout</h1>
    </div>
    <a href="{{ storefront_route('cart') }}" class="text-sm text-amber-400 hover:text-amber-300 font-medium">
        <i class="fas fa-arrow-left mr-1"></i> Back to Cart
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

    <!-- Checkout Form -->
    <div class="lg:col-span-2">
        <form action="{{ storefront_route('checkout.process') }}" method="POST" id="checkoutForm" class="space-y-6">
            @csrf
            {!! \App\Support\FormToken::field('checkout') !!}

            <!-- Customer Information -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-user text-amber-600"></i> Customer Information
                </h3>

                @if(!$customer)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1">Full Name *</label>
                        <input type="text" name="name" required class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1">Email *</label>
                        <input type="email" name="email" required class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1">Phone *</label>
                        <input type="text" name="phone" required class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1">City</label>
                        <input type="text" name="city" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1">Delivery Address</label>
                        <textarea name="address" rows="2" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500"></textarea>
                    </div>
                </div>
                @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1">Name</label>
                        <input type="text" value="{{ $customer->name }}" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm bg-gray-50" readonly>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1">Email</label>
                        <input type="text" value="{{ $customer->email }}" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm bg-gray-50" readonly>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1">Phone</label>
                        <input type="text" value="{{ $customer->phone }}" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm bg-gray-50" readonly>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1">City</label>
                        <input type="text" name="city" value="{{ $customer->city }}" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1">Delivery Address</label>
                        <textarea name="delivery_address" rows="2" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500">{{ $customer->address }}</textarea>
                    </div>
                </div>
                @endif
            </div>

            <!-- Measurements -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-ruler-combined text-amber-600"></i> Measurements
                </h3>

                @if($measurements->count() > 0)
                <div class="mb-4">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Saved Measurements</label>
                    <select name="measurement_id" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500">
                        <option value="">-- Select Saved Measurements --</option>
                        @foreach($measurements as $measurement)
                        <option value="{{ $measurement->id }}">{{ $measurement->name ?? 'Standard' }} - Chest: {{ $measurement->chest }}", Waist: {{ $measurement->waist }}"</option>
                        @endforeach
                    </select>
                </div>
                @endif

                <div class="p-4 bg-amber-50 border border-amber-200/70 rounded-xl">
                    <p class="text-xs text-amber-900">
                        <i class="fas fa-info-circle text-amber-600 mr-1.5"></i>
                        No measurements saved? Our master tailor will contact you for measurements after order placement.
                    </p>
                </div>
            </div>

            <!-- Additional Information -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-4">
                <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-clipboard-list text-amber-600"></i> Additional Information
                </h3>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Special Instructions (Optional)</label>
                    <textarea name="customization_notes" rows="3" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500" placeholder="Collar, cuff, pocket or fitting preferences..."></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Expected Delivery Date</label>
                        <input type="date" name="delivery_date" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Notes</label>
                        <input type="text" name="notes" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500" placeholder="Any additional notes?">
                    </div>
                </div>
            </div>

            <!-- Payment Method -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-credit-card text-amber-600"></i> Payment Method
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <label class="flex items-start gap-3 p-4 border border-gray-200 rounded-xl cursor-pointer hover:border-amber-500 transition">
                        <input type="radio" name="payment_method" value="cash" class="mt-1 text-amber-600 focus:ring-amber-500 payment-method-radio" checked>
                        <div>
                            <span class="font-bold text-sm text-gray-900 block">Cash on Delivery</span>
                            <span class="text-xs text-gray-500">Pay in Rs when you receive your order</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-4 border border-gray-200 rounded-xl cursor-pointer hover:border-amber-500 transition">
                        <input type="radio" name="payment_method" value="bank" class="mt-1 text-amber-600 focus:ring-amber-500 payment-method-radio">
                        <div>
                            <span class="font-bold text-sm text-gray-900 block">Bank Transfer</span>
                            <span class="text-xs text-gray-500">Place the order now and pay by bank transfer as guided by the shop</span>
                        </div>
                    </label>

                    @if($stripeEnabled ?? false)
                    <label class="flex items-start gap-3 p-4 border border-gray-200 rounded-xl cursor-pointer hover:border-amber-500 transition">
                        <input type="radio" name="payment_method" value="card" class="mt-1 text-amber-600 focus:ring-amber-500 payment-method-radio">
                        <div>
                            <span class="font-bold text-sm text-gray-900 block">Card Payment (Stripe)</span>
                            <span class="text-xs text-gray-500">Pay securely online using credit/debit card</span>
                        </div>
                    </label>
                    @else
                    <div class="flex items-start gap-3 p-4 border border-dashed border-gray-200 rounded-xl bg-gray-50">
                        <div>
                            <span class="font-bold text-sm text-gray-400 block">Card Payment (Stripe)</span>
                            <span class="text-xs text-gray-400">Online card payment is not available right now — please choose Cash on Delivery or Bank Transfer.</span>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <button type="submit" id="checkoutBtn" class="w-full bg-[#141418] hover:bg-gray-900 text-amber-400 py-4 rounded-xl font-bold transition shadow-lg text-sm tracking-wide">
                <i class="fas fa-check-circle mr-2"></i> Place Order (Cash on Delivery)
            </button>
        </form>
    </div>

    <!-- Order Summary -->
    <div class="lg:col-span-1">
        <div class="bg-[#141418] text-white rounded-2xl border border-amber-500/20 shadow-lg p-6 sticky top-24">
            <h3 class="text-lg font-bold text-amber-400 mb-4">Your Order</h3>

            <div class="space-y-3 max-h-96 overflow-y-auto mb-4 text-sm">
                @foreach($cart as $item)
                <div class="flex justify-between text-gray-300">
                    <span>{{ $item['name'] }} × {{ $item['quantity'] }}</span>
                    <span class="font-semibold text-white">{{ \App\Support\Money::format(\App\Support\Money::lineTotal($item['quantity'], $item['price'])) }}</span>
                </div>
                @endforeach
            </div>

            <div class="border-t border-white/10 pt-4 space-y-2 text-sm">
                <div class="flex justify-between text-gray-300">
                    <span>Subtotal:</span>
                    <span class="text-white">{{ \App\Support\Money::format($subtotal) }}</span>
                </div>
                <div class="flex justify-between text-gray-300">
                    <span>Delivery Fee:</span>
                    <span class="text-white">{{ \App\Support\Money::toPaisa($deliveryFee) > 0 ? \App\Support\Money::format($deliveryFee) : 'Free' }}</span>
                </div>
                <div class="flex justify-between text-gray-300">
                    <span>Tax (5%):</span>
                    <span class="text-white">{{ \App\Support\Money::format($tax) }}</span>
                </div>
                <div class="flex justify-between pt-3 border-t border-white/10">
                    <span class="text-base font-bold text-white">Total:</span>
                    <span class="text-xl font-bold text-amber-400">{{ \App\Support\Money::format($total) }}</span>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
    document.querySelectorAll('.payment-method-radio').forEach(radio => {
        radio.addEventListener('change', function() {
            const checkoutBtn = document.getElementById('checkoutBtn');
            if (!checkoutBtn) return;
            if (this.value === 'card') {
                checkoutBtn.innerHTML = '<i class="fab fa-stripe mr-2"></i> Pay with Stripe';
            } else if (this.value === 'bank') {
                checkoutBtn.innerHTML = '<i class="fas fa-university mr-2"></i> Place Order (Bank Transfer)';
            } else {
                checkoutBtn.innerHTML = '<i class="fas fa-check-circle mr-2"></i> Place Order (Cash on Delivery)';
            }
        });
    });
</script>
@endsection
