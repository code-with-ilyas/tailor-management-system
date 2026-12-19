@extends('layouts.ecommerce')

@section('title', 'Dubai Tailors - Premium Tailoring Services')

@section('content')

<!-- Hero Section -->
<div class="relative bg-gradient-to-r from-blue-600 to-indigo-600 rounded-2xl overflow-hidden mb-12">
    <div class="absolute inset-0 bg-black opacity-20"></div>
    <div class="relative z-10 py-16 px-8 text-center text-white">
        <h1 class="text-4xl md:text-5xl font-bold mb-4">Premium Tailoring Services</h1>
        <p class="text-lg md:text-xl mb-6">Custom-made clothing tailored to perfection</p>
        <a href="{{ storefront_route('shop') }}" class="inline-block bg-white text-blue-600 px-6 py-3 rounded-lg font-semibold hover:bg-gray-100 transition">
            Shop Now
        </a>
    </div>
</div>

<!-- Featured Designs -->
<section class="mb-12">
    <h2 class="text-2xl font-bold text-gray-800 mb-6">Featured Designs</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
        @foreach($featuredDesigns as $design)
        <div class="bg-white rounded-xl shadow-sm product-card overflow-hidden">
            <div class="h-48 bg-gradient-to-r from-blue-500 to-indigo-600 flex items-center justify-center">
                @if($design->image)
                <img src="{{ asset('uploads/designs/' . $design->image) }}" alt="{{ $design->name }}" class="w-full h-full object-cover">
                @else
                <i class="fas fa-tshirt text-5xl text-white/50"></i>
                @endif
            </div>
            <div class="p-4">
                <h3 class="font-bold text-lg text-gray-800">{{ $design->name }}</h3>
                <p class="text-gray-500 text-sm">{{ ucfirst($design->category) }}</p>
                <div class="flex justify-between items-center mt-3">
                    <span class="text-xl font-bold text-blue-600">{{ \App\Support\Money::format($design->price) }}</span>
                    <form action="{{ storefront_route('cart.add') }}" method="POST">
                        @csrf
                        <input type="hidden" name="design_id" value="{{ $design->id }}">
                        <button type="submit" class="bg-blue-600 text-white px-3 py-1.5 rounded-lg text-sm hover:bg-blue-700">
                            <i class="fas fa-cart-plus"></i> Add
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</section>

<!-- New Arrivals -->
<section class="mb-12">
    <h2 class="text-2xl font-bold text-gray-800 mb-6">New Arrivals</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
        @foreach($newArrivals as $design)
        <div class="bg-white rounded-xl shadow-sm product-card overflow-hidden">
            <div class="h-48 bg-gradient-to-r from-green-500 to-teal-600 flex items-center justify-center">
                @if($design->image)
                <img src="{{ asset('uploads/designs/' . $design->image) }}" alt="{{ $design->name }}" class="w-full h-full object-cover">
                @else
                <i class="fas fa-tshirt text-5xl text-white/50"></i>
                @endif
            </div>
            <div class="p-4">
                <h3 class="font-bold text-lg text-gray-800">{{ $design->name }}</h3>
                <p class="text-gray-500 text-sm">{{ ucfirst($design->category) }}</p>
                <div class="flex justify-between items-center mt-3">
                    <span class="text-xl font-bold text-green-600">{{ \App\Support\Money::format($design->price) }}</span>
                    <form action="{{ storefront_route('cart.add') }}" method="POST">
                        @csrf
                        <input type="hidden" name="design_id" value="{{ $design->id }}">
                        <button type="submit" class="bg-green-600 text-white px-3 py-1.5 rounded-lg text-sm hover:bg-green-700">
                            <i class="fas fa-cart-plus"></i> Add
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</section>

<!-- Features -->
<section class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-12">
    <div class="bg-white rounded-xl shadow-sm p-6 text-center">
        <i class="fas fa-tshirt text-4xl text-blue-600 mb-3"></i>
        <h3 class="font-bold text-lg">Custom Tailoring</h3>
        <p class="text-gray-500 text-sm">Made-to-measure clothing for perfect fit</p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-6 text-center">
        <i class="fas fa-ruler-combined text-4xl text-blue-600 mb-3"></i>
        <h3 class="font-bold text-lg">Free Measurements</h3>
        <p class="text-gray-500 text-sm">Professional measurement service</p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-6 text-center">
        <i class="fas fa-truck text-4xl text-blue-600 mb-3"></i>
        <h3 class="font-bold text-lg">Free Delivery</h3>
        <p class="text-gray-500 text-sm">Free delivery across Dubai</p>s
    </div>
</section>

@endsection