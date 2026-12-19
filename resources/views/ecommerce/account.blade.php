@extends('layouts.app')

@section('title', 'My Account - Dubai Tailors')

@section('content')

<div class="max-w-6xl mx-auto">
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        
        <!-- Sidebar Menu -->
        <div class="md:col-span-1">
            <div class="bg-white rounded-xl shadow-sm p-6 sticky top-24">
                <div class="text-center mb-6">
                    <div class="w-24 h-24 bg-gradient-to-r from-blue-500 to-blue-600 rounded-full flex items-center justify-center mx-auto mb-3 shadow-md">
                        <span class="text-3xl font-bold text-white">{{ substr($user->name, 0, 2) }}</span>
                    </div>
                    <h3 class="font-semibold text-gray-800 text-lg">{{ $user->name }}</h3>
                    <p class="text-sm text-gray-500">{{ $user->email }}</p>
                </div>
                
                <div class="border-t pt-4 space-y-1">
                    <a href="{{ storefront_route('account') }}" 
                       class="flex items-center gap-3 px-4 py-3 text-gray-700 rounded-lg hover:bg-gray-50 transition {{ request()->routeIs(['ecommerce.account', 'storefront.account']) ? 'bg-blue-50 text-blue-600' : '' }}">
                        <i class="fas fa-tachometer-alt w-5"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="{{ storefront_route('orders') }}" 
                       class="flex items-center gap-3 px-4 py-3 text-gray-700 rounded-lg hover:bg-gray-50 transition {{ request()->routeIs(['ecommerce.orders', 'storefront.orders']) ? 'bg-blue-50 text-blue-600' : '' }}">
                        <i class="fas fa-shopping-bag w-5"></i>
                        <span>My Orders</span>
                        @if($orders->count() > 0)
                            <span class="ml-auto bg-gray-200 text-gray-700 text-xs rounded-full px-2 py-0.5">{{ $orders->count() }}</span>
                        @endif
                    </a>
                    <a href="{{ storefront_route('measurements') }}" 
                       class="flex items-center gap-3 px-4 py-3 text-gray-700 rounded-lg hover:bg-gray-50 transition {{ request()->routeIs(['ecommerce.measurements', 'storefront.measurements']) ? 'bg-blue-50 text-blue-600' : '' }}">
                        <i class="fas fa-ruler-combined w-5"></i>
                        <span>My Measurements</span>
                    </a>
                    <a href="{{ storefront_route('profile') }}" 
                       class="flex items-center gap-3 px-4 py-3 text-gray-700 rounded-lg hover:bg-gray-50 transition {{ request()->routeIs(['ecommerce.profile', 'storefront.profile']) ? 'bg-blue-50 text-blue-600' : '' }}">
                        <i class="fas fa-user-edit w-5"></i>
                        <span>Profile Settings</span>
                    </a>
                    <form action="{{ route('logout') }}" method="POST" class="mt-4">
                        @csrf
                        <button type="submit" class="w-full flex items-center gap-3 px-4 py-3 text-red-600 rounded-lg hover:bg-red-50 transition">
                            <i class="fas fa-sign-out-alt w-5"></i>
                            <span>Logout</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Main Content - Dashboard -->
        <div class="md:col-span-3">
            
            <!-- Welcome Card -->
            <div class="bg-gradient-to-r from-blue-600 to-indigo-600 rounded-xl p-6 text-white mb-6">
                <h2 class="text-2xl font-bold mb-2">Welcome back, {{ $user->name }}!</h2>
                <p class="text-blue-100">Manage your orders, measurements, and profile from your account dashboard.</p>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                <div class="bg-white rounded-xl shadow-sm p-5 text-center border border-gray-100">
                    <i class="fas fa-shopping-bag text-3xl text-blue-500 mb-2"></i>
                    <p class="text-2xl font-bold text-gray-800">{{ $orders->total() }}</p>
                    <p class="text-sm text-gray-500">Total Orders</p>
                </div>
                <div class="bg-white rounded-xl shadow-sm p-5 text-center border border-gray-100">
                    <i class="fas fa-money-bill-wave text-3xl text-green-500 mb-2"></i>
                    <p class="text-2xl font-bold text-gray-800">{{ \App\Support\Money::format($orders->sum('total_amount')) }}</p>
                    <p class="text-sm text-gray-500">Total Spent</p>
                </div>
                <div class="bg-white rounded-xl shadow-sm p-5 text-center border border-gray-100">
                    <i class="fas fa-ruler-combined text-3xl text-purple-500 mb-2"></i>
                    <p class="text-2xl font-bold text-gray-800">{{ $measurements->count() ?? 0 }}</p>
                    <p class="text-sm text-gray-500">Saved Measurements</p>
                </div>
            </div>

            <!-- Recent Orders -->
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                    <h3 class="text-lg font-semibold text-gray-800">Recent Orders</h3>
                    <a href="{{ storefront_route('orders') }}" class="text-sm text-blue-600 hover:text-blue-700">View All →</a>
                </div>
                
                <div class="table-wrap">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Order #</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase col-med">Date</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Total</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($orders->take(5) as $order)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-3 font-mono text-sm">{{ $order->order_number }}</td>
                                <td class="px-6 py-3 text-sm col-med">{{ $order->created_at->format('d M Y') }}</td>
                                <td class="px-6 py-3 text-right font-semibold">{{ \App\Support\Money::format($order->total_amount) }}</td>
                                <td class="px-6 py-3">
                                    <span class="px-2 py-1 text-xs rounded-full 
                                        @if($order->status == 'delivered') bg-green-100 text-green-800
                                        @elseif($order->status == 'cancelled') bg-red-100 text-red-800
                                        @elseif($order->status == 'ready') bg-blue-100 text-blue-800
                                        @else bg-yellow-100 text-yellow-800 @endif">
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
                                    <i class="fas fa-shopping-bag text-4xl mb-2 text-gray-300"></i>
                                    <p>No orders yet</p>
                                    <a href="{{ storefront_route('shop') }}" class="text-blue-600 mt-2 inline-block">Start Shopping →</a>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-6">
                <a href="{{ storefront_route('shop') }}" class="bg-blue-50 hover:bg-blue-100 rounded-xl p-4 flex items-center justify-between transition">
                    <div>
                        <p class="font-semibold text-gray-800">Continue Shopping</p>
                        <p class="text-sm text-gray-500">Explore our latest designs</p>
                    </div>
                    <i class="fas fa-arrow-right text-blue-600"></i>
                </a>
                <a href="{{ storefront_route('measurements') }}" class="bg-purple-50 hover:bg-purple-100 rounded-xl p-4 flex items-center justify-between transition">
                    <div>
                        <p class="font-semibold text-gray-800">Add Measurements</p>
                        <p class="text-sm text-gray-500">Save your body measurements</p>
                    </div>
                    <i class="fas fa-arrow-right text-purple-600"></i>
                </a>
            </div>

        </div>
    </div>
</div>

@endsection