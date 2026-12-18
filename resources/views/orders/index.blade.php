@extends('layouts.master')

@section('title', 'Orders - Tailor Management System')
@section('page_title', 'Orders')
@section('page_subtitle', 'Manage all customer orders')

@section('content')

<div class="space-y-6">
    
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Orders</h1>
            <p class="text-sm text-gray-500 mt-1">View and manage all customer orders</p>
        </div>
        <a href="{{ route('orders.create') }}" 
           class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200">
            <i class="fas fa-plus"></i>
            <span>New Order</span>
        </a>
    </div>

    <!-- Success/Error Messages -->
    @if(session('success'))
    <div class="p-4 rounded-lg bg-green-50 border-l-4 border-green-500 text-green-700">
        <div class="flex items-center">
            <i class="fas fa-check-circle mr-2"></i>
            <span>{{ session('success') }}</span>
        </div>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 rounded-lg bg-red-50 border-l-4 border-red-500 text-red-700">
        <div class="flex items-center">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <span>{{ session('error') }}</span>
        </div>
    </div>
    @endif

    <!-- Stats Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-4">
        <div class="bg-white rounded-xl shadow-sm p-3 text-center border-l-4 border-gray-500">
            <p class="text-xs text-gray-500">All Orders</p>
            <p class="text-xl font-bold text-gray-800">{{ \App\Models\Order::count() }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-3 text-center border-l-4 border-yellow-500">
            <p class="text-xs text-gray-500">Pending</p>
            <p class="text-xl font-bold text-yellow-600">{{ \App\Models\Order::where('status', 'pending')->count() }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-3 text-center border-l-4 border-blue-500">
            <p class="text-xs text-gray-500">Confirmed</p>
            <p class="text-xl font-bold text-blue-600">{{ \App\Models\Order::where('status', 'confirmed')->count() }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-3 text-center border-l-4 border-purple-500">
            <p class="text-xs text-gray-500">Cutting</p>
            <p class="text-xl font-bold text-purple-600">{{ \App\Models\Order::where('status', 'cutting')->count() }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-3 text-center border-l-4 border-indigo-500">
            <p class="text-xs text-gray-500">Stitching</p>
            <p class="text-xl font-bold text-indigo-600">{{ \App\Models\Order::where('status', 'stitching')->count() }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-3 text-center border-l-4 border-green-500">
            <p class="text-xs text-gray-500">Ready</p>
            <p class="text-xl font-bold text-green-600">{{ \App\Models\Order::where('status', 'ready')->count() }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-3 text-center border-l-4 border-red-500">
            <p class="text-xs text-gray-500">Delivered</p>
            <p class="text-xl font-bold text-red-600">{{ \App\Models\Order::where('status', 'delivered')->count() }}</p>
        </div>
    </div>

    <!-- Live Search & Smart Filtering Bar -->
    <form method="GET" action="{{ route('orders.index') }}" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="lg:col-span-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search order #, customer, phone, WhatsApp, tailor..."
                    class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500">
            </div>
            <div>
                <select name="status" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500">
                    <option value="">All Stages</option>
                    @foreach(\App\Models\Order::getStatuses() as $key => $label)
                        <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="payment_status" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500">
                    <option value="">All Payments</option>
                    <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="partial" {{ request('payment_status') === 'partial' ? 'selected' : '' }}>Partial</option>
                    <option value="unpaid" {{ request('payment_status') === 'unpaid' ? 'selected' : '' }}>Unpaid / Due</option>
                </select>
            </div>
            <div>
                <input type="date" name="from_date" value="{{ request('from_date') }}" title="From Date" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-[#141418] text-amber-400 font-semibold px-4 py-2 rounded-xl text-sm hover:bg-gray-900 transition">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>
                <a href="{{ route('orders.index') }}" class="px-3 py-2 rounded-xl border border-gray-200 text-gray-600 text-sm hover:bg-gray-50" title="Reset">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </div>
    </form>

    <!-- Orders Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Order #</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Customer</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Total</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Paid</th>
                        <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Due</th>
                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($orders as $order)
                    <tr class="hover:bg-gray-50 transition-colors duration-200">
                        <td class="px-6 py-4">
                            <span class="font-mono text-sm font-semibold text-blue-600">{{ $order->order_number }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 flex items-center justify-center">
                                    <span class="text-xs font-bold text-white">{{ substr($order->customer->name, 0, 2) }}</span>
                                </div>
                                <span class="font-medium text-gray-800">{{ $order->customer->name }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $order->order_date->format('d M Y') }}</td>
                        <td class="px-6 py-4 text-right font-semibold text-gray-800">PKR {{ number_format($order->total_amount, 0) }}</td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 text-xs rounded-full {{ $order->status_badge }}">
                                {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right text-green-600 font-semibold">PKR {{ number_format($order->paid_amount, 0) }}</td>
                        <td class="px-6 py-4 text-right text-red-600 font-semibold">PKR {{ number_format($order->remaining_amount, 0) }}</td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex justify-center gap-2">
                                <a href="{{ route('orders.show', $order) }}" 
                                   class="text-blue-600 hover:text-blue-800 transition-colors" 
                                   title="View Order">
                                    <i class="fas fa-eye"></i>
                                </a>
                                @if($order->status != 'delivered' && $order->status != 'cancelled')
                                <a href="{{ route('orders.edit', $order) }}" 
                                   class="text-yellow-600 hover:text-yellow-800 transition-colors" 
                                   title="Edit Order">
                                    <i class="fas fa-edit"></i>
                                </a>
                                @endif
                                @if($order->status == 'pending')
                                <form action="{{ route('orders.destroy', $order) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            class="text-red-600 hover:text-red-800 transition-colors" 
                                            title="Delete Order"
                                            onclick="return confirm('Delete this order?')">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <i class="fas fa-shopping-cart text-5xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500">No orders found</p>
                                <p class="text-sm text-gray-400 mt-1">Click "New Order" to create your first order</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Pagination -->
    <div class="mt-4">
        {{ $orders->links() }}
    </div>
    
</div>

@endsection