@extends('layouts.ecommerce')

@section('title', 'Order Confirmation - ' . ($activeBranch->name ?? 'Bespoke Tailor'))

@section('content')
@php
    $currency = $activeBranch->currency_symbol ?? 'PKR';
    $shopName = $activeBranch->name ?? 'Bespoke Tailor';
@endphp

<div class="max-w-2xl mx-auto text-center">
    <div class="bg-white rounded-3xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="bg-[#141418] text-white px-6 py-8 border-b border-amber-500/20">
            <div class="w-16 h-16 bg-amber-500 text-[#141418] rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
                <i class="fas fa-check-circle text-3xl"></i>
            </div>
            <h1 class="text-2xl font-bold mb-1">Order Placed Successfully!</h1>
            <p class="text-sm text-gray-300">Thank you for choosing {{ $shopName }}</p>
        </div>

        <div class="px-6 py-8">
            <div class="bg-[#f8f8fa] border border-gray-200/70 rounded-2xl p-5 mb-6">
                <p class="text-xs uppercase tracking-wider text-gray-500">Order Number</p>
                <p class="text-2xl font-bold text-amber-600 mt-1">{{ $order->order_number }}</p>
                <p class="text-xs uppercase tracking-wider text-gray-500 mt-4">Tracking ID</p>
                <p class="text-2xl font-bold text-gray-900 mt-1">{{ $order->tracking_code }}</p>
                <p class="text-xs text-gray-500 mt-2">Save this tracking ID to track cutting &amp; stitching progress anytime — no phone number needed.</p>
            </div>

            <div class="grid grid-cols-2 gap-4 mb-6">
                <div class="p-4 bg-[#f8f8fa] rounded-2xl">
                    <p class="text-xs text-gray-500">Total Amount</p>
                    <p class="text-lg font-bold text-gray-900 mt-1">{{ \App\Support\Money::format($order->total_amount) }}</p>
                </div>
                <div class="p-4 bg-[#f8f8fa] rounded-2xl">
                    <p class="text-xs text-gray-500">Payment Method</p>
                    <p class="text-lg font-bold text-gray-900 mt-1">{{ ucfirst($order->payment_method) }}</p>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="{{ storefront_route('track-order', ['tracking_code' => $order->tracking_code]) }}"
                   class="bg-[#141418] hover:bg-gray-900 text-amber-400 px-6 py-3 rounded-xl font-bold text-sm transition">
                    <i class="fas fa-truck mr-2"></i> Track Order
                </a>
                <a href="{{ storefront_route('shop') }}"
                   class="bg-amber-500 hover:bg-amber-600 text-[#141418] px-6 py-3 rounded-xl font-bold text-sm transition">
                    <i class="fas fa-shopping-bag mr-2"></i> Continue Shopping
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
