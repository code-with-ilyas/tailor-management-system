@extends('layouts.master')

@section('title', 'Measurements - Tailor Management System')
@section('page_title', 'Customer Measurements')
@section('page_subtitle', 'Manage all customer body measurements')

@section('content')

<div class="space-y-6">
    
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Measurements</h1>
            <p class="text-sm text-gray-500 mt-1">View and manage all customer body measurements</p>
        </div>
        <a href="{{ route('measurements.create') }}" 
           class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200">
            <i class="fas fa-plus"></i>
            <span>Add Measurements</span>
        </a>
    </div>

    <form method="GET" action="{{ route('measurements.index') }}" data-live-search data-live-target="#measurements-results" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <i class="fas fa-search absolute left-4 top-3.5 text-gray-400"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search by customer name, phone or measurement name..." autocomplete="off" class="w-full pl-11 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>
            
        </div>
    </form>

    <div id="measurements-results">
        @include('measurements._results')
    </div>
    
</div>

@endsection