@extends('layouts.ecommerce')

@section('title', 'My Measurements - Dubai Tailors')

@section('content')

<div class="grid grid-cols-1 md:grid-cols-4 gap-6">
    
    <!-- Sidebar -->
    <div class="md:col-span-1">
        @include('ecommerce.partials.account-sidebar')
    </div>
    
    <!-- Main Content -->
    <div class="md:col-span-3">
        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-white flex justify-between items-center">
                <h3 class="text-lg font-semibold text-gray-800">My Measurements</h3>
                <a href="{{ route('measurements.create', ['customer_id' => $customer->id]) }}" 
                   class="text-sm text-blue-600 hover:text-blue-700">
                    <i class="fas fa-plus mr-1"></i> Add Measurements
                </a>
            </div>
            
            <div class="divide-y divide-gray-200">
                @forelse($measurements as $measurement)
                <div class="p-4 flex justify-between items-center hover:bg-gray-50">
                    <div>
                        <p class="font-medium text-gray-800">{{ $measurement->name ?? 'Standard Measurements' }}</p>
                        <p class="text-sm text-gray-500">Chest: {{ $measurement->chest ?? '-' }}\" | Waist: {{ $measurement->waist ?? '-' }}\" | Length: {{ $measurement->length ?? '-' }}\"</p>
                        <p class="text-xs text-gray-400">Shoulders: {{ $measurement->shoulders ?? '-' }}\" | Sleeves: {{ $measurement->sleeves ?? '-' }}\"</p>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('measurements.show', $measurement) }}" class="text-blue-600 hover:text-blue-800">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="{{ route('measurements.edit', $measurement) }}" class="text-yellow-600 hover:text-yellow-800">
                            <i class="fas fa-edit"></i>
                        </a>
                    </div>
                </div>
                @empty
                <div class="p-8 text-center text-gray-500">
                    <i class="fas fa-ruler-combined text-4xl mb-3 text-gray-300"></i>
                    <p>No measurements saved yet.</p>
                    <a href="{{ route('measurements.create', ['customer_id' => $customer->id]) }}" class="text-blue-600 mt-2 inline-block">
                        Add your first measurements
                    </a>
                </div>
                @endforelse
            </div>
        </div>
    </div>
    
</div>

@endsection