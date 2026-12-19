@extends('layouts.ecommerce')

@section('title', 'Track Order - ' . ($activeBranch->name ?? 'Tailor Studio'))

@section('content')
@php
    $currency = $activeBranch->currency_symbol ?? 'Rs.';
@endphp

<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-3xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="px-6 py-5 bg-[#141418] text-white border-b border-amber-500/20 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-500/15 text-amber-400 flex items-center justify-center">
                    <i class="fas fa-truck"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold">Track Your Order</h2>
                    <p class="text-xs text-gray-400">Live Cutting, Stitching & Delivery Status</p>
                </div>
            </div>
        </div>

        <div class="p-6 sm:p-8">
            @if(session('error'))
                <div class="mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">{{ session('error') }}</div>
            @endif
            <form method="POST" action="{{ route('ecommerce.track-order.submit') }}" class="mb-6">
                @csrf
                <div class="flex flex-col sm:flex-row gap-3">
                    <input type="text" name="order_number" value="{{ old('order_number', request('order_number')) }}" required
                           placeholder="Order number (e.g., ORD-00001)"
                           class="flex-1 px-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:border-amber-500 text-sm">
                    <input type="tel" name="phone" value="{{ old('phone') }}" required
                           placeholder="Your phone number"
                           class="flex-1 px-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:border-amber-500 text-sm">
                    <button type="submit" class="bg-[#141418] hover:bg-gray-900 text-amber-400 font-semibold px-6 py-3 rounded-xl transition text-sm">
                        <i class="fas fa-search mr-2"></i> Track Order
                    </button>
                </div>
                <p class="text-[11px] text-gray-400 mt-2">For your privacy, order details are shown only when the phone number matches the order.</p>
            </form>

            @if(isset($order))
            <div class="border border-gray-200 rounded-2xl p-6 space-y-6">
                <div class="flex flex-wrap justify-between items-start gap-4">
                    <div>
                        <span class="text-xs uppercase tracking-wider text-gray-400">Order Number</span>
                        <h3 class="text-2xl font-bold text-gray-900">{{ $order->order_number }}</h3>
                        <p class="text-xs text-gray-500 mt-1">Placed on {{ $order->created_at->format('d M Y') }}</p>
                    </div>
                    <span class="px-4 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider bg-[#141418] text-amber-400">
                        {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                    </span>
                </div>

                <div>
                    <h4 class="font-semibold text-gray-800 mb-2 text-sm">Order Items</h4>
                    <div class="space-y-2 bg-[#f8f8fa] rounded-xl p-4">
                        @foreach($order->items as $item)
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-700">{{ $item->design_name }} × {{ $item->quantity }}</span>
                            <span class="font-semibold text-gray-900">{{ $currency }} {{ number_format($item->total, 0) }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>

                <div class="border-t border-gray-100 pt-4 space-y-1.5 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Total Amount:</span>
                        <span class="font-bold text-gray-900">{{ $currency }} {{ number_format($order->total_amount, 0) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Paid:</span>
                        <span class="text-emerald-600 font-semibold">{{ $currency }} {{ number_format($order->paid_amount, 0) }}</span>
                    </div>
                    @if($order->remaining_amount > 0)
                    <div class="flex justify-between">
                        <span class="text-gray-600">Remaining Due:</span>
                        <span class="text-red-600 font-semibold">{{ $currency }} {{ number_format($order->remaining_amount, 0) }}</span>
                    </div>
                    @endif
                </div>

                <div>
                    <h4 class="font-semibold text-gray-800 mb-4 text-sm">Order Progress Timeline</h4>
                    @php
                        $statuses = [
                            'pending' => 'Order Placed',
                            'confirmed' => 'Order Confirmed',
                            'cutting' => 'Cutting in Progress',
                            'stitching' => 'Stitching in Progress',
                            'quality_check' => 'Quality Check',
                            'ready' => 'Ready for Delivery',
                            'delivered' => 'Delivered',
                        ];
                        $statusKeys = array_keys($statuses);
                        $currentIndex = array_search($order->status, $statusKeys);
                    @endphp
                    <div class="space-y-3">
                        @foreach($statuses as $key => $label)
                        @php
                            $stepIndex = array_search($key, $statusKeys);
                            $isDone = $currentIndex !== false && $currentIndex >= $stepIndex;
                            $isCurrent = $order->status === $key;
                        @endphp
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center shrink-0
                                {{ $isCurrent ? 'bg-[#141418] text-amber-400 ring-4 ring-amber-400/20' : ($isDone ? 'bg-amber-500 text-[#141418]' : 'bg-gray-200 text-gray-500') }}">
                                @if($isDone)
                                    <i class="fas fa-check text-xs"></i>
                                @else
                                    <span class="text-xs font-semibold">{{ $loop->iteration }}</span>
                                @endif
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-semibold {{ $isDone ? 'text-gray-900' : 'text-gray-400' }}">{{ $label }}</p>
                                @if($isCurrent)
                                    <p class="text-xs text-amber-600 font-medium">Current Stage</p>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>

                <div class="p-4 bg-[#141418] text-white rounded-xl text-center">
                    <p class="text-xs text-gray-300">Have questions about your order?</p>
                    <a href="{{ route('contact-us') }}" class="text-amber-400 hover:text-amber-300 text-sm font-semibold mt-1 inline-block">
                        Contact Atelier Support <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
            @elseif(request('order_number'))
            <div class="text-center py-10 bg-[#f8f8fa] rounded-2xl border border-dashed border-gray-300">
                <i class="fas fa-search text-4xl text-amber-500/50 mb-3"></i>
                <p class="text-gray-600 font-medium">Order not found. Please verify your order number and try again.</p>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
