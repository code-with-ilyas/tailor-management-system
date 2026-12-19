@extends('layouts.ecommerce')

@section('title', 'My Orders - Dubai Tailors')

@section('content')

<div class="grid grid-cols-1 md:grid-cols-4 gap-6">
    
    <!-- Sidebar -->
    <div class="md:col-span-1">
        @include('ecommerce.partials.account-sidebar')
    </div>
    
    <!-- Main Content -->
    <div class="md:col-span-3">
        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-white">
                <h3 class="text-lg font-semibold text-gray-800">My Orders</h3>
            </div>
            
            <div class="table-wrap">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Order #</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 col-med">Date</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">Total</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Status</th>
                            <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($orders as $order)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-3 font-mono text-sm">{{ $order->order_number }}</td>
                            <td class="px-6 py-3 text-sm col-med">{{ $order->created_at->format('d M Y') }}</td>
                            <td class="px-6 py-3 text-right font-semibold">{{ \App\Support\Money::format($order->total_amount) }}</td>
                            <td class="px-6 py-3">
                                <span class="px-2 py-1 text-xs rounded-full {{ $order->status_badge }}">
                                    {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-center">
                                <a href="{{ storefront_route('track-order', ['tracking_code' => $order->tracking_code]) }}" 
                                   class="text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                No orders found
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            @if($orders->hasPages())
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $orders->links() }}
            </div>
            @endif
        </div>
    </div>
    
</div>

@endsection