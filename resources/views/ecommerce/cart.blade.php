@extends('layouts.ecommerce')

@section('title', 'Shopping Cart - ' . ($activeBranch->name ?? 'Tailor Studio'))

@section('content')
@php
    $currency = 'Rs';
@endphp

<div class="bg-[#141418] text-white rounded-3xl p-6 sm:p-8 mb-8 border border-amber-500/20 flex items-center justify-between">
    <div>
        <span class="text-xs font-bold uppercase tracking-widest text-amber-400">Your Selection</span>
        <h1 class="text-2xl sm:text-3xl font-bold mt-1">Shopping Cart</h1>
    </div>
    <a href="{{ storefront_route('shop') }}" class="text-sm text-amber-400 hover:text-amber-300 font-medium">
        <i class="fas fa-arrow-left mr-1"></i> Continue Shopping
    </a>
</div>

@if(count($cart) > 0)
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

    <!-- Cart Items -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="divide-y divide-gray-100">
                @foreach($cart as $id => $item)
                <div class="p-5 flex flex-col sm:flex-row justify-between items-center gap-4">
                    <div class="flex items-center gap-4 flex-1">
                        <div class="w-16 h-16 bg-[#141418] rounded-xl flex items-center justify-center text-amber-400 shrink-0">
                            <i class="fas fa-tshirt text-2xl"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-900">{{ $item['name'] }}</h3>
                            <p class="text-amber-600 font-semibold text-sm">{{ \App\Support\Money::format($item['price']) }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-4">
                        <div class="flex items-center border border-gray-200 rounded-xl overflow-hidden">
                            <button class="qty-btn w-8 h-8 text-gray-600 hover:bg-gray-100" data-id="{{ $id }}" data-change="-1">-</button>
                            <input type="number" class="qty-input w-12 text-center border-0 text-sm font-semibold" value="{{ $item['quantity'] }}" min="1" data-id="{{ $id }}" readonly>
                            <button class="qty-btn w-8 h-8 text-gray-600 hover:bg-gray-100" data-id="{{ $id }}" data-change="1">+</button>
                        </div>
                        <div class="text-right min-w-[80px]">
                            <p class="font-bold text-gray-900">{{ \App\Support\Money::format(\App\Support\Money::lineTotal($item['quantity'], $item['price'])) }}</p>
                        </div>
                        <form action="{{ storefront_route('cart.remove', $id) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-red-500 hover:text-red-700 p-2">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <div class="mt-4 flex justify-end">
            <form action="{{ storefront_route('cart.clear') }}" method="POST">
                @csrf
                <button type="submit" class="text-sm text-red-500 hover:text-red-700 font-medium">
                    <i class="fas fa-trash-alt mr-1"></i> Clear Cart
                </button>
            </form>
        </div>
    </div>

    <!-- Order Summary -->
    <div class="lg:col-span-1">
        <div class="bg-[#141418] text-white rounded-2xl border border-amber-500/20 shadow-lg p-6 sticky top-24">
            <h3 class="text-lg font-bold text-amber-400 mb-4">Order Summary</h3>

            <div class="space-y-2.5 border-b border-white/10 pb-4 text-sm">
                <div class="flex justify-between text-gray-300">
                    <span>Subtotal:</span>
                    <span class="font-semibold text-white">{{ \App\Support\Money::format($subtotal) }}</span>
                </div>
                <div class="flex justify-between text-gray-300">
                    <span>Delivery Fee:</span>
                    <span class="font-semibold text-white">{{ \App\Support\Money::toPaisa($deliveryFee) > 0 ? \App\Support\Money::format($deliveryFee) : 'Free' }}</span>
                </div>
                <div class="flex justify-between text-gray-300">
                    <span>Tax (5%):</span>
                    <span class="font-semibold text-white">{{ \App\Support\Money::format($tax) }}</span>
                </div>
            </div>

            <div class="flex justify-between mt-4 pb-5">
                <span class="text-base font-bold text-white">Total:</span>
                <span class="text-xl font-bold text-amber-400">{{ \App\Support\Money::format($total) }}</span>
            </div>

            <a href="{{ storefront_route('checkout') }}" class="w-full bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-[#141418] py-3.5 rounded-xl font-bold transition block text-center shadow-md">
                Proceed to Checkout <i class="fas fa-arrow-right ml-1.5"></i>
            </a>
        </div>
    </div>

</div>
@else
<div class="bg-white rounded-3xl border border-gray-100 shadow-sm text-center py-14 px-4">
    <div class="w-20 h-20 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center mx-auto mb-4">
        <i class="fas fa-shopping-bag text-3xl"></i>
    </div>
    <h2 class="text-2xl font-bold text-gray-900 mb-2">Your cart is empty</h2>
    <p class="text-gray-500 mb-6 text-sm">Explore our bespoke designs and add your favorite styles.</p>
    <a href="{{ storefront_route('shop') }}" class="bg-[#141418] hover:bg-gray-900 text-amber-400 px-7 py-3 rounded-xl font-bold transition inline-block">
        Explore Designs
    </a>
</div>
@endif

<script>
    document.querySelectorAll('.qty-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const designId = this.dataset.id;
            const change = parseInt(this.dataset.change);
            const input = document.querySelector(`.qty-input[data-id="${designId}"]`);
            const newQty = parseInt(input.value) + change;
            if (newQty < 1) return;

            fetch('{{ storefront_route("cart.update") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ design_id: designId, quantity: newQty })
            }).then(() => location.reload());
        });
    });
</script>
@endsection
