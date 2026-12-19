@extends('layouts.master')

@section('title', 'Inventory & Suppliers - ' . ($activeBranch->name ?? 'Bespoke Tailor'))
@section('page_title', 'Inventory & Suppliers')
@section('page_subtitle', 'Track fabrics, linings, buttons, zips, stock-in/out & low-stock alerts')

@section('content')
@php $currency = $activeBranch->currency_symbol ?? 'PKR'; @endphp

<div class="space-y-6">
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif

    <!-- Top Alert & Filter -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('inventory.index', ['low_stock' => 1]) }}" class="px-4 py-2 rounded-xl {{ $lowStockCount > 0 ? 'bg-red-600 text-white' : 'bg-emerald-100 text-emerald-800' }} text-xs font-bold">
                <i class="fas fa-exclamation-triangle mr-1.5"></i> Low Stock Alerts: {{ $lowStockCount }}
            </a>
            @if(request()->hasAny(['search', 'category', 'low_stock']))
                <a href="{{ route('inventory.index') }}" class="text-xs text-amber-600 font-semibold hover:underline">Show All</a>
            @endif
        </div>
        <form method="GET" action="{{ route('inventory.index') }}" data-live-search data-live-target="#inventory-results" class="flex flex-wrap gap-2">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search fabric / item..." autocomplete="off" class="px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
            <select name="category" class="px-3 py-2 border border-gray-200 rounded-xl text-sm">
                <option value="">All Categories</option>
                @foreach($categories ?? [] as $category)
                    <option value="{{ $category }}" {{ request('category') === $category ? 'selected' : '' }}>{{ ucfirst($category) }}</option>
                @endforeach
            </select>
            <label class="inline-flex items-center gap-2 px-3 py-2 border border-gray-200 rounded-xl text-xs font-semibold text-gray-700">
                <input type="checkbox" name="low_stock" value="1" {{ request('low_stock') ? 'checked' : '' }} class="rounded border-gray-300 text-amber-600"> Low stock only
            </label>
        </form>
    </div>

    <div id="inventory-results">
        @include('inventory._results')
    </div>

    <!-- Add Item & Add Supplier -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h3 class="font-bold text-gray-900 mb-4">Add Fabric / Accessory Item</h3>
            <form action="{{ route('inventory.items.store') }}" method="POST" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="name" placeholder="Item Name *" required class="px-3 py-2 border rounded-xl text-sm">
                    <select name="category" class="px-3 py-2 border rounded-xl text-sm">
                        @foreach(['fabric', 'lining', 'button', 'zip', 'thread', 'accessory'] as $cat)
                            <option value="{{ $cat }}">{{ ucfirst($cat) }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="unit" value="meters" placeholder="Unit (meters/pcs)" required class="px-3 py-2 border rounded-xl text-sm">
                    <select name="supplier_id" class="px-3 py-2 border rounded-xl text-sm">
                        <option value="">-- Supplier (Optional) --</option>
                        @foreach($suppliers as $sup)<option value="{{ $sup->id }}">{{ $sup->name }}</option>@endforeach
                    </select>
                    <input type="number" name="quantity" step="0.01" value="0" placeholder="Opening Qty" required class="px-3 py-2 border rounded-xl text-sm">
                    <input type="number" name="min_stock_alert" step="0.01" value="5" placeholder="Min Alert Qty" required class="px-3 py-2 border rounded-xl text-sm">
                    <input type="number" name="cost_price" step="0.01" value="0" placeholder="Cost Price ({{ $currency }})" required class="px-3 py-2 border rounded-xl text-sm">
                </div>
                <button type="submit" class="px-5 py-2.5 bg-[#141418] text-amber-400 font-bold rounded-xl text-sm">Add Inventory Item</button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h3 class="font-bold text-gray-900 mb-4">Add Supplier Profile</h3>
            <form action="{{ route('inventory.suppliers.store') }}" method="POST" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="name" placeholder="Supplier Name *" required class="px-3 py-2 border rounded-xl text-sm">
                    <input type="text" name="phone" placeholder="Phone" class="px-3 py-2 border rounded-xl text-sm">
                    <input type="email" name="email" placeholder="Email" class="px-3 py-2 border rounded-xl text-sm">
                    <input type="text" name="address" placeholder="Address" class="px-3 py-2 border rounded-xl text-sm">
                </div>
                <button type="submit" class="px-5 py-2.5 bg-[#141418] text-amber-400 font-bold rounded-xl text-sm">Add Supplier</button>
            </form>
        </div>
    </div>
</div>
@endsection
