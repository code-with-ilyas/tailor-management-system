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

    <!-- Designs Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        @forelse($designs as $design)
        <div class="bg-white rounded-xl shadow-lg overflow-hidden hover:shadow-xl transition-all duration-300 group">
            
            <!-- Design Image -->
            <div class="relative h-48 bg-gradient-to-r from-blue-500 to-indigo-600 flex items-center justify-center">
                @if($design->image)
                    <img src="{{ asset('uploads/designs/' . $design->image) }}" alt="{{ $design->name }}" class="w-full h-full object-cover">
                @else
                    <i class="fas fa-tshirt text-6xl text-white/30"></i>
                @endif
                
                <!-- Status Badge -->
                <div class="absolute top-3 right-3">
                    @if($design->is_active)
                        <span class="px-2 py-1 text-xs rounded-full bg-green-500 text-white">Active</span>
                    @else
                        <span class="px-2 py-1 text-xs rounded-full bg-red-500 text-white">Inactive</span>
                    @endif
                </div>
            </div>
            
            <!-- Design Info -->
            <div class="p-4">
                <h3 class="font-bold text-lg text-gray-800 truncate">{{ $design->name }}</h3>
                <div class="flex items-center gap-2 mt-1">
                    <span class="px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-600">
                        <i class="fas fa-tag mr-1"></i>{{ ucfirst($design->category) }}
                    </span>
                    <span class="px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-600">
                        <i class="fas fa-venus-mars mr-1"></i>{{ ucfirst($design->gender) }}
                    </span>
                </div>
                <p class="text-2xl font-bold text-blue-600 mt-2">PKR {{ number_format($design->price, 0) }}</p>
                <p class="text-xs text-gray-500 mt-1 truncate">{{ $design->description ?? 'No description' }}</p>
            </div>
            
            <!-- Action Buttons -->
            <div class="px-4 pb-4 flex gap-2">
                <a href="{{ route('designs.show', $design) }}" 
                   class="flex-1 text-center bg-blue-500 hover:bg-blue-600 text-white px-3 py-1.5 rounded-lg text-sm transition">
                    <i class="fas fa-eye mr-1"></i> View
                </a>
                <a href="{{ route('designs.edit', $design) }}" 
                   class="flex-1 text-center bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-1.5 rounded-lg text-sm transition">
                    <i class="fas fa-edit mr-1"></i> Edit
                </a>
                @if($design->orderItems->count() == 0)
                <form action="{{ route('designs.destroy', $design) }}" method="POST" class="flex-1">
                    @csrf
                    @method('DELETE')
                    <button type="submit" 
                            class="w-full bg-red-500 hover:bg-red-600 text-white px-3 py-1.5 rounded-lg text-sm transition"
                            onclick="return confirm('Delete this design?')">
                        <i class="fas fa-trash-alt mr-1"></i> Delete
                    </button>
                </form>
                @endif
            </div>
            
        </div>
        @empty
        <div class="col-span-full text-center py-12">
            <div class="flex flex-col items-center justify-center">
                <i class="fas fa-tshirt text-5xl text-gray-300 mb-3"></i>
                <p class="text-gray-500">No designs found</p>
                <p class="text-sm text-gray-400 mt-1">Click "Add Design" to create your first design</p>
            </div>
        </div>
        @endforelse
    </div>
    
    <!-- Pagination -->
    <div class="mt-4">
        {{ $designs->links() }}
    </div>
    
</div>

@endsection