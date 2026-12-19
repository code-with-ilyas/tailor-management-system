@extends('layouts.master')

@section('title', 'Payments - Tailor Management System')
@section('page_title', 'Payments')
@section('page_subtitle', 'Manage all customer payments')

@section('content')

<div class="space-y-6">
    
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Payments</h1>
            <p class="text-sm text-gray-500 mt-1">View and manage all customer payments</p>
        </div>
        <a href="{{ route('payments.create') }}" 
           class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200">
            <i class="fas fa-plus"></i>
            <span>Record Payment</span>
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
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-blue-500">
            <p class="text-xs text-gray-500 uppercase">Total Payments</p>
            <p class="text-2xl font-bold text-gray-800">{{ $summary['count'] ?? $payments->total() }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-green-500">
            <p class="text-xs text-gray-500 uppercase">Total Amount</p>
            <p class="text-2xl font-bold text-green-600">{{ \App\Support\Money::format($summary['total'] ?? 0) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-purple-500">
            <p class="text-xs text-gray-500 uppercase">This Month</p>
            <p class="text-2xl font-bold text-purple-600">
                {{ \App\Support\Money::format($summary['this_month'] ?? 0) }}
            </p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-yellow-500">
            <p class="text-xs text-gray-500 uppercase">Average Payment</p>
            <p class="text-2xl font-bold text-yellow-600">
                {{ \App\Support\Money::format($summary['average'] ?? 0) }}
            </p>
        </div>
    </div>

    <form method="GET" action="{{ route('payments.index') }}" data-live-search data-live-target="#payments-results" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <i class="fas fa-search absolute left-4 top-3.5 text-gray-400"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search by customer, phone, order number or transaction..." autocomplete="off" class="w-full pl-11 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>
            <select name="payment_method" class="px-3 py-2.5 border border-gray-200 rounded-xl text-sm">
                <option value="">All Methods</option>
                @foreach(['cash' => 'Cash', 'bank' => 'Bank', 'online' => 'Online', 'card' => 'Card'] as $method => $label)
                    <option value="{{ $method }}" {{ request('payment_method') === $method ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div id="payments-results">
        @include('payments._results')
    </div>
    
</div>

@endsection