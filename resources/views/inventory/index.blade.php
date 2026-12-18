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
        <form method="GET" action="{{ route('inventory.index') }}" class="flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search fabric / item..." class="px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
            <button type="submit" class="px-4 py-2 bg-[#141418] text-amber-400 rounded-xl text-xs font-bold">Search</button>
        </form>
    </div>

    <!-- Inventory Items Table -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Item &amp; Category</th>
                    <th class="px-5 py-3.5">Supplier</th>
                    <th class="px-5 py-3.5">Stock Qty</th>
                    <th class="px-5 py-3.5">Cost Price</th>
                    <th class="px-5 py-3.5">Stock In / Out</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($items as $item)
                <tr class="{{ $item->isLowStock() ? 'bg-red-50/40' : '' }}">
                    <td class="px-5 py-4">
                        <div class="font-bold text-gray-900">{{ $item->name }}</div>
                        <div class="text-xs text-gray-500 capitalize">{{ $item->category }} {{ $item->sku ? '• SKU: ' . $item->sku : '' }}</div>
                    </td>
                    <td class="px-5 py-4 text-gray-600">{{ $item->supplier->name ?? '-' }}</td>
                    <td class="px-5 py-4">
                        <span class="font-bold {{ $item->isLowStock() ? 'text-red-600' : 'text-gray-900' }}">{{ $item->quantity }} {{ $item->unit }}</span>
                        @if($item->isLowStock())
                            <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-600 text-white">LOW</span>
                        @endif
                    </td>
                    <td class="px-5 py-4 text-gray-700">{{ $currency }} {{ number_format($item->cost_price, 0) }}</td>
                    <td class="px-5 py-4">
                        <form action="{{ route('inventory.adjust', $item) }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                            @csrf
                            <select name="type" class="px-2 py-1 border border-gray-200 rounded-lg text-xs">
                                <option value="in">+ Stock In (Purchase)</option>
                                <option value="out">- Stock Out</option>
                            </select>
                            <input type="number" name="quantity" step="0.01" min="0.01" placeholder="Qty" required class="w-20 px-2 py-1 border border-gray-200 rounded-lg text-xs">
                            <input type="number" name="unit_cost" step="0.01" min="0" placeholder="Unit cost" class="w-24 px-2 py-1 border border-gray-200 rounded-lg text-xs">
                            <select name="supplier_id" class="px-2 py-1 border border-gray-200 rounded-lg text-xs">
                                <option value="">Supplier…</option>
                                @foreach($suppliers as $sup)<option value="{{ $sup->id }}" {{ $item->supplier_id === $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>@endforeach
                            </select>
                            <button type="submit" class="px-3 py-1 bg-[#141418] text-amber-400 rounded-lg text-xs font-semibold">Apply</button>
                        </form>
                        <details class="mt-2">
                            <summary class="text-[11px] font-semibold text-amber-700 cursor-pointer">Edit item</summary>
                            <form action="{{ route('inventory.items.update', $item) }}" method="POST" class="mt-2 grid grid-cols-2 gap-2 p-3 bg-gray-50 rounded-xl border border-gray-200">
                                @csrf @method('PUT')
                                <input type="text" name="name" value="{{ $item->name }}" required class="px-2 py-1.5 border rounded-lg text-xs">
                                <input type="text" name="category" value="{{ $item->category }}" required class="px-2 py-1.5 border rounded-lg text-xs">
                                <input type="text" name="unit" value="{{ $item->unit }}" required class="px-2 py-1.5 border rounded-lg text-xs">
                                <input type="number" name="min_stock_alert" step="0.01" min="0" value="{{ $item->min_stock_alert }}" required class="px-2 py-1.5 border rounded-lg text-xs">
                                <input type="number" name="cost_price" step="0.01" min="0" value="{{ $item->cost_price }}" required class="px-2 py-1.5 border rounded-lg text-xs">
                                <input type="number" name="sale_price" step="0.01" min="0" value="{{ $item->sale_price }}" class="px-2 py-1.5 border rounded-lg text-xs">
                                <button class="col-span-2 px-3 py-1.5 bg-[#141418] text-amber-400 rounded-lg text-xs font-semibold">Save Item</button>
                            </form>
                            <form action="{{ route('inventory.items.destroy', $item) }}" method="POST" class="mt-2" onsubmit="return confirm('Delete this item?')">
                                @csrf @method('DELETE')
                                <button class="px-3 py-1.5 bg-red-50 text-red-600 rounded-lg text-xs font-semibold">Delete Item</button>
                            </form>
                        </details>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-gray-500">No inventory items added yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $items->links() }}</div>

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
