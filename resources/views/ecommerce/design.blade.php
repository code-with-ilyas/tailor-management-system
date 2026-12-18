@extends('layouts.ecommerce')

@section('title', $design->name . ' - ' . ($activeBranch->name ?? 'Tailor Studio'))

@section('content')
@php
    $currency = $activeBranch->currency_symbol ?? 'Rs.';
@endphp

<div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 lg:p-8 grid grid-cols-1 md:grid-cols-2 gap-8">
    <div class="bg-gradient-to-br from-[#141418] to-[#262630] rounded-2xl h-96 flex items-center justify-center overflow-hidden">
        @if($design->image)
            <img src="{{ asset('uploads/designs/' . $design->image) }}" alt="{{ $design->name }}" class="w-full h-full object-cover">
        @else
            <i class="fas fa-tshirt text-8xl text-amber-400/40"></i>
        @endif
    </div>

    <div class="flex flex-col justify-between">
        <div>
            <div class="flex items-center gap-2 mb-3">
                <span class="px-3 py-1 text-xs font-semibold rounded-full bg-amber-50 text-amber-700 uppercase">{{ ucfirst($design->category) }}</span>
                <span class="px-3 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-700">{{ ucfirst($design->gender) }}</span>
            </div>
            <h1 class="text-3xl font-bold text-gray-900 mb-2">{{ $design->name }}</h1>
            <p class="text-3xl font-bold text-amber-600 mb-5">{{ $currency }} {{ number_format($design->price, 0) }}</p>

            <div class="border-t border-gray-100 pt-4">
                <h3 class="font-semibold text-gray-800 mb-2">Description</h3>
                <p class="text-gray-600 text-sm leading-relaxed">{{ $design->description ?? 'Custom tailored garment crafted to your exact measurements.' }}</p>
            </div>
        </div>

        <div class="mt-6 space-y-4">
            <form action="{{ route('ecommerce.cart.add') }}" method="POST">
                @csrf
                <input type="hidden" name="design_id" value="{{ $design->id }}">
                <button type="submit" class="w-full bg-[#141418] hover:bg-gray-900 text-amber-400 py-3.5 rounded-xl font-bold transition shadow-md">
                    <i class="fas fa-cart-plus mr-2"></i> Add to Cart
                </button>
            </form>

            <div class="p-4 bg-[#f8f8fa] border border-gray-200/70 rounded-xl text-xs text-gray-600">
                <i class="fas fa-info-circle text-amber-600 mr-1.5"></i>
                Need custom measurements? You can select or enter your measurements during checkout.
            </div>
        </div>
    </div>
</div>

@if($relatedDesigns->count() > 0)
<div class="mt-12">
    <h2 class="text-2xl font-bold text-gray-900 mb-6">You May Also Like</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-6">
        @foreach($relatedDesigns as $related)
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm product-card overflow-hidden">
            <a href="{{ route('ecommerce.design', $related->slug) }}">
                <div class="h-44 bg-gradient-to-br from-[#1b1b22] to-[#2b2b36] flex items-center justify-center">
                    @if($related->image)
                        <img src="{{ asset('uploads/designs/' . $related->image) }}" alt="{{ $related->name }}" class="w-full h-full object-cover">
                    @else
                        <i class="fas fa-tshirt text-4xl text-amber-400/40"></i>
                    @endif
                </div>
            </a>
            <div class="p-4">
                <a href="{{ route('ecommerce.design', $related->slug) }}">
                    <h3 class="font-bold text-gray-900 hover:text-amber-600">{{ $related->name }}</h3>
                </a>
                <p class="text-base font-bold text-amber-600 mt-1">{{ $currency }} {{ number_format($related->price, 0) }}</p>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif
@endsection
