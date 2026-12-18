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

    <!-- Measurements Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">#</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Customer</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Chest</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Waist</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Length</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Shoulders</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Sleeves</th>
                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Default</th>
                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($measurements as $index => $measurement)
                    <tr class="hover:bg-gray-50 transition-colors duration-200">
                        <td class="px-6 py-4 text-sm text-gray-500">
                            {{ $measurements->firstItem() + $index }}
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 flex items-center justify-center">
                                    <span class="text-xs font-bold text-white">{{ substr($measurement->customer->name, 0, 2) }}</span>
                                </div>
                                <span class="font-medium text-gray-800">{{ $measurement->customer->name }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <i class="fas fa-tag text-gray-400 mr-1 text-xs"></i>
                            {{ $measurement->name ?? 'Standard' }}
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $measurement->chest ?? '-' }}\"</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $measurement->waist ?? '-' }}\"</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $measurement->length ?? '-' }}\"</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $measurement->shoulders ?? '-' }}\"</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $measurement->sleeves ?? '-' }}\"</td>
                        <td class="px-6 py-4 text-center">
                            @if($measurement->is_default)
                                <i class="fas fa-star text-yellow-500 text-lg"></i>
                            @else
                                <i class="fas fa-star text-gray-300 text-lg"></i>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex justify-center gap-2">
                                <a href="{{ route('measurements.print', ['measurement' => $measurement->id, 'autoprint' => 1, 'return_to' => 'index']) }}"
                                   class="text-amber-600 hover:text-amber-800 transition-colors"
                                   title="Print A4 Half-Page Slip">
                                    <i class="fas fa-print"></i>
                                </a>
                                <a href="{{ route('measurements.show', $measurement) }}" 
                                   class="text-blue-600 hover:text-blue-800 transition-colors" 
                                   title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('measurements.edit', $measurement) }}" 
                                   class="text-yellow-600 hover:text-yellow-800 transition-colors" 
                                   title="Edit Measurements">
                                    <i class="fas fa-edit"></i>
                                </a>
                                @if($measurement->orders->count() == 0)
                                <form action="{{ route('measurements.destroy', $measurement) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            class="text-red-600 hover:text-red-800 transition-colors" 
                                            title="Delete"
                                            onclick="return confirm('Delete these measurements?')">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <i class="fas fa-ruler-combined text-5xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500">No measurements found</p>
                                <p class="text-sm text-gray-400 mt-1">Click "Add Measurements" to create customer measurements</p>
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
        {{ $measurements->links() }}
    </div>
    
</div>

@endsection