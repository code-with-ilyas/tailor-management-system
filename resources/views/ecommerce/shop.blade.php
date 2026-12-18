@extends('layouts.ecommerce')

@section('title', 'Designs Catalog - ' . ($activeBranch->name ?? 'Tailor Studio'))

@section('content')
@php
    $currency = $activeBranch->currency_symbol ?? 'Rs.';
@endphp

<!-- Luxury Page Header -->
<div class="bg-[#141418] text-white rounded-3xl p-6 sm:p-8 mb-8 border border-amber-500/20 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <span class="text-xs font-bold uppercase tracking-widest text-amber-400">Bespoke Collection</span>
        <h1 class="text-2xl sm:text-3xl font-bold mt-1">Explore Tailoring Designs</h1>
    </div>
    <p class="text-sm text-gray-300">Showing {{ $designs->firstItem() ?? 0 }} - {{ $designs->lastItem() ?? 0 }} of {{ $designs->total() }} designs</p>
</div>

<div class="flex flex-col md:flex-row gap-8">

    <!-- Sidebar Filters -->
    <div class="md:w-1/4">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 sticky top-24">
            <h3 class="font-bold text-lg text-gray-900 mb-4 flex items-center gap-2">
                <i class="fas fa-sliders-h text-amber-600"></i> Filters
            </h3>

            <form method="GET" action="{{ route('ecommerce.shop') }}" id="filterForm" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 mb-1.5">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search designs..."
                           class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 mb-1.5">Category</label>
                    <select name="category" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500">
                        <option value="">All Categories</option>
                        @foreach($categories as $category)
                        <option value="{{ $category }}" {{ request('category') == $category ? 'selected' : '' }}>
                            {{ ucfirst($category) }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 mb-1.5">Gender</label>
                    <select name="gender" class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500">
                        <option value="">All</option>
                        @foreach($genders as $gender)
                        <option value="{{ $gender }}" {{ request('gender') == $gender ? 'selected' : '' }}>
                            {{ ucfirst($gender) }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="w-full bg-[#141418] text-amber-400 font-semibold py-2.5 rounded-xl hover:bg-gray-900 transition text-sm">
                    Apply Filters
                </button>
                <a href="{{ route('ecommerce.shop') }}" class="block text-center text-xs text-gray-500 hover:text-amber-600">
                    Clear All
                </a>
            </form>
        </div>
    </div>

    <!-- Products Grid -->
    <div class="md:w-3/4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($designs as $design)
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm product-card overflow-hidden group">
                <a href="{{ route('ecommerce.design', $design->slug) }}">
                    <div class="h-56 bg-gradient-to-br from-[#1b1b22] to-[#2b2b36] flex items-center justify-center overflow-hidden">
                        @if($design->image)
                            <img src="{{ asset('uploads/designs/' . $design->image) }}" alt="{{ $design->name }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        @else
                            <i class="fas fa-tshirt text-6xl text-amber-400/50"></i>
                        @endif
                    </div>
                </a>
                <div class="p-5">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-semibold uppercase tracking-wider bg-amber-50 text-amber-700 px-2.5 py-0.5 rounded-full">{{ ucfirst($design->category) }}</span>
                        <span class="text-[11px] bg-gray-100 text-gray-600 px-2.5 py-0.5 rounded-full">{{ ucfirst($design->gender) }}</span>
                    </div>
                    <a href="{{ route('ecommerce.design', $design->slug) }}">
                        <h3 class="font-bold text-lg text-gray-900 hover:text-amber-600 transition">{{ $design->name }}</h3>
                    </a>
                    <div class="flex justify-between items-center mt-4 pt-3 border-t border-gray-100">
                        <span class="text-lg font-bold text-gray-900">{{ $currency }} {{ number_format($design->price, 0) }}</span>
                        <form action="{{ route('ecommerce.cart.add') }}" method="POST">
                            @csrf
                            <input type="hidden" name="design_id" value="{{ $design->id }}">
                            <button type="submit" class="bg-[#141418] text-amber-400 px-3.5 py-2 rounded-xl text-xs font-semibold hover:bg-amber-500 hover:text-[#141418] transition">
                                <i class="fas fa-cart-plus mr-1"></i> Add
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            @empty
            <div class="col-span-full bg-white rounded-2xl border border-dashed border-gray-300 text-center py-12">
                <i class="fas fa-tshirt text-5xl text-amber-400/50 mb-3"></i>
                <p class="text-gray-500 font-medium">No designs found matching your filters.</p>
            </div>
            @endforelse
        </div>

        <div class="mt-8">
            {{ $designs->appends(request()->query())->links() }}
        </div>
    </div>

</div>
@endsection
