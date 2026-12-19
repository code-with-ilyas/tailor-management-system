@extends('layouts.master')

@section('title', 'Design Details - Tailor Management System')
@section('page_title', 'Design Details')
@section('page_subtitle', 'View design information')

@section('content')

<div class="max-w-4xl mx-auto">
    
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        
        <!-- Header -->
        <div class="px-6 py-5 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-white">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-16 h-16 rounded-xl bg-gradient-to-r from-blue-500 to-indigo-600 flex items-center justify-center">
                        <i class="fas fa-tshirt text-3xl text-white/80"></i>
                    </div>
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">{{ $design->name }}</h2>
                        <p class="text-sm text-gray-500">Created on {{ $design->created_at->format('d M Y') }}</p>
                    </div>
                </div>
                <div>
                    @if($design->is_active)
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                            <i class="fas fa-check-circle mr-1"></i> Active
                        </span>
                    @else
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
                            <i class="fas fa-times-circle mr-1"></i> Inactive
                        </span>
                    @endif
                </div>
            </div>
        </div>
        
        <div class="p-6">
            
            <!-- Design Image -->
            @if($design->image)
            <div class="mb-6 flex justify-center">
                <img src="{{ asset('uploads/designs/' . $design->image) }}" alt="{{ $design->name }}" 
                     class="max-w-full h-64 object-cover rounded-lg shadow-md">
            </div>
            @endif
            
            <!-- Design Information Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                
                <div class="space-y-4">
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-xs text-gray-500 uppercase mb-1">Design Name</p>
                        <p class="text-md font-semibold text-gray-800">{{ $design->name }}</p>
                    </div>
                    
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-xs text-gray-500 uppercase mb-1">Category</p>
                        <p class="text-md font-semibold text-gray-800">
                            <span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800">
                                {{ ucfirst($design->category) }}
                            </span>
                        </p>
                    </div>
                    
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-xs text-gray-500 uppercase mb-1">Gender</p>
                        <p class="text-md font-semibold text-gray-800">
                            <span class="px-2 py-1 text-xs rounded-full bg-purple-100 text-purple-800">
                                {{ ucfirst($design->gender) }}
                            </span>
                        </p>
                    </div>
                </div>
                
                <div class="space-y-4">
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-xs text-gray-500 uppercase mb-1">Price</p>
                        <p class="text-2xl font-bold text-blue-600">{{ \App\Support\Money::format($design->price) }}</p>
                    </div>
                    
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-xs text-gray-500 uppercase mb-1">Display Order</p>
                        <p class="text-md font-semibold text-gray-800">{{ $design->display_order }}</p>
                    </div>
                    
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-xs text-gray-500 uppercase mb-1">Total Orders</p>
                        <p class="text-md font-semibold text-gray-800">{{ $design->orderItems->count() }} orders</p>
                    </div>
                </div>
                
            </div>
            
            <!-- Description -->
            @if($design->description)
            <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                <p class="text-xs text-gray-500 uppercase mb-2">Description</p>
                <p class="text-gray-700">{{ $design->description }}</p>
            </div>
            @endif
            
            <!-- Order Items Using This Design -->
            <div class="mt-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-3 flex items-center gap-2">
                    <i class="fas fa-shopping-cart text-blue-500"></i>
                    Orders Using This Design
                </h3>
                
                <div class="table-wrap">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500">Order #</th>
                                <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500">Customer</th>
                                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-500 col-med">Quantity</th>
                                <th class="px-4 py-2 text-right text-xs font-semibold text-gray-500">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($design->orderItems as $item)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-2">
                                    <a href="{{ route('orders.show', $item->order) }}" class="text-blue-600 hover:underline">
                                        {{ $item->order->order_number }}
                                    </a>
                                </td>
                                <td class="px-4 py-2">{{ $item->order->customer->name }}</td>
                                <td class="px-4 py-2 text-right col-med">{{ $item->quantity }}<\/td>
                                <td class="px-4 py-2 text-right font-semibold">{{ \App\Support\Money::format($item->total) }}<\/td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-gray-500">
                                    No orders using this design yet
                                <\/td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="flex gap-3 pt-6 mt-6 border-t border-gray-200">
                <a href="{{ route('designs.edit', $design) }}" 
                   class="inline-flex items-center gap-2 bg-yellow-600 hover:bg-yellow-700 text-white px-5 py-2.5 rounded-lg transition">
                    <i class="fas fa-edit"></i>
                    <span>Edit Design</span>
                </a>
                <a href="{{ route('designs.index') }}" 
                   class="inline-flex items-center gap-2 bg-gray-500 hover:bg-gray-600 text-white px-5 py-2.5 rounded-lg transition">
                    <i class="fas fa-arrow-left"></i>
                    <span>Back to Designs</span>
                </a>
            </div>
            
        </div>
    </div>
    
</div>

@endsection