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
    <form method="GET" action="{{ route('orders.index') }}" data-live-search data-live-target="#orders-results" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-3">
            <div class="lg:col-span-2">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search order #, customer, phone, WhatsApp, tailor..." autocomplete="off"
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
            <div>
                <input type="date" name="to_date" value="{{ request('to_date') }}" title="To Date" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm">
            </div>
            <div>
                <select name="late" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500">
                    <option value="">All Deliveries</option>
                    <option value="1" {{ request('late') ? 'selected' : '' }}>Overdue Only</option>
                </select>
            </div>
        </div>
    </form>

    <div id="orders-results">
        @include('orders._results')
    </div>
    
</div>

@endsection