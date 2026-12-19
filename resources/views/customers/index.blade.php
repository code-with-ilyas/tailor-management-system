@extends('layouts.master')

@section('title', 'Customers - Tailor Management System')
@section('page_title', 'Customers')
@section('page_subtitle', 'Manage all customer records')

@section('content')

<div class="space-y-6">
    
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Customers</h1>
            <p class="text-sm text-gray-500 mt-1">View and manage all customer records</p>
        </div>
        <a href="{{ route('customers.create') }}" 
           class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200">
            <i class="fas fa-plus"></i>
            <span>Add Customer</span>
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

    <!-- Live Search Bar -->
    <form method="GET" action="{{ route('customers.index') }}" data-live-search data-live-target="#customers-results" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 flex flex-col sm:flex-row gap-3">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search by customer name, phone, WhatsApp, email, or city..." autocomplete="off"
            class="flex-1 px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500">
        <div class="flex gap-2">
            @if(request('search'))
                <a href="{{ route('customers.index') }}" class="px-4 py-2 rounded-xl border border-gray-200 text-gray-600 text-sm hover:bg-gray-50">Reset</a>
            @endif
        </div>
    </form>

    <div id="customers-results">
        @include('customers._results')
    </div>
    
</div>

@endsection