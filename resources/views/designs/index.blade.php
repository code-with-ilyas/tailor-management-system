@extends('layouts.master')

@section('title', 'Designs - Tailor Management System')
@section('page_title', 'Designs')
@section('page_subtitle', 'Manage all clothing designs')

@section('content')

<div class="space-y-6">
    
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Designs</h1>
            <p class="text-sm text-gray-500 mt-1">View and manage all clothing designs</p>
        </div>
        <a href="{{ route('designs.create') }}" 
           class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-200">
            <i class="fas fa-plus"></i>
            <span>Add Design</span>
        </a>
    </div>

    <form method="GET" action="{{ route('designs.index') }}" data-live-search data-live-target="#designs-results" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <i class="fas fa-search absolute left-4 top-3.5 text-gray-400"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search design name, category or description..." autocomplete="off" class="w-full pl-11 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>
            <select name="category" class="px-3 py-2.5 border border-gray-200 rounded-xl text-sm">
                <option value="">All Categories</option>
                @foreach($categories ?? [] as $category)
                    <option value="{{ $category }}" {{ request('category') === $category ? 'selected' : '' }}>{{ $category }}</option>
                @endforeach
            </select>
            <select name="gender" class="px-3 py-2.5 border border-gray-200 rounded-xl text-sm">
                <option value="">All Genders</option>
                @foreach($genders ?? [] as $gender)
                    <option value="{{ $gender }}" {{ request('gender') === $gender ? 'selected' : '' }}>{{ $gender }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div id="designs-results">
        @include('designs._results')
    </div>
    
</div>

@endsection