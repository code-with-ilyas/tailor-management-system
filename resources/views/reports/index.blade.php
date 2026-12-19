@extends('layouts.master')

@section('title', 'Reports - Tailor Management System')
@section('page_title', 'Reports Dashboard')
@section('page_subtitle', 'View business analytics and insights')

@section('content')

<div class="space-y-6">
    
    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-blue-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 uppercase">Total Orders</p>
                    <p class="text-2xl font-bold text-gray-800">{{ $totalOrders }}</p>
                </div>
                <i class="fas fa-shopping-cart text-3xl text-blue-300"></i>
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-green-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 uppercase">Total Revenue</p>
                    <p class="text-2xl font-bold text-green-600">{{ \App\Support\Money::format($totalRevenue) }}</p>
                </div>
                <i class="fas fa-chart-line text-3xl text-green-300"></i>
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-purple-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 uppercase">Total Paid</p>
                    <p class="text-2xl font-bold text-purple-600">{{ \App\Support\Money::format($totalPaid) }}</p>
                </div>
                <i class="fas fa-credit-card text-3xl text-purple-300"></i>
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-red-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 uppercase">Outstanding Baqaya (Ledger)</p>
                    <p class="text-2xl font-bold text-red-600">{{ \App\Support\Money::format($totalPending) }}</p>
                </div>
                <i class="fas fa-clock text-3xl text-red-300"></i>
            </div>
        </div>
    </div>
    
    <!-- Time Period Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div class="bg-white rounded-xl shadow-sm p-4 text-center">
            <p class="text-sm text-gray-500">Today</p>
            <p class="text-xl font-bold text-blue-600">{{ $todayOrders }} Orders</p>
            <p class="text-lg font-semibold text-green-600">{{ \App\Support\Money::format($todayRevenue) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-4 text-center">
            <p class="text-sm text-gray-500">This Month</p>
            <p class="text-xl font-bold text-blue-600">{{ $monthlyOrders }} Orders</p>
            <p class="text-lg font-semibold text-green-600">{{ \App\Support\Money::format($monthlyRevenue) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-4 text-center">
            <p class="text-sm text-gray-500">This Year</p>
            <p class="text-xl font-bold text-blue-600">{{ $yearlyOrders }} Orders</p>
            <p class="text-lg font-semibold text-green-600">{{ \App\Support\Money::format($yearlyRevenue) }}</p>
        </div>
    </div>
    
    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- Order Status Distribution -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-white">
                <h3 class="text-lg font-semibold text-gray-800">Order Status Distribution</h3>
            </div>
            <div class="p-6">
                <div class="space-y-3">
                    @foreach($statusCounts as $status)
                    <div>
                        <div class="flex justify-between mb-1">
                            <span class="text-sm text-gray-600">{{ ucfirst(str_replace('_', ' ', $status->status)) }}</span>
                            <span class="text-sm font-semibold">{{ $status->total }} orders</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            @php $percentage = ($status->total / $totalOrders) * 100; @endphp
                            <div class="bg-blue-600 h-2 rounded-full" style="width: {{ $percentage }}%"></div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        
        <!-- Top Selling Designs -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-white">
                <h3 class="text-lg font-semibold text-gray-800">Top Selling Designs</h3>
            </div>
            <div class="divide-y divide-gray-200">
                @foreach($topDesigns as $index => $design)
                <div class="flex justify-between items-center p-4 hover:bg-gray-50">
                    <div class="flex items-center gap-3">
                        <div class="w-6 h-6 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-sm">
                            {{ $index + 1 }}
                        </div>
                        <div>
                            <p class="font-medium text-gray-800">{{ $design->name }}</p>
                            <p class="text-xs text-gray-500">{{ $design->order_items_count }} sales</p>
                        </div>
                    </div>
                    <p class="font-semibold text-green-600">{{ \App\Support\Money::format($design->order_items_sum_total ?? 0) }}</p>
                </div>
                @endforeach
            </div>
        </div>
        
    </div>
    
    <!-- Top Customers & Recent Orders -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- Top Customers -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-white">
                <h3 class="text-lg font-semibold text-gray-800">Top Customers</h3>
            </div>
            <div class="divide-y divide-gray-200">
                @foreach($topCustomers as $index => $customer)
                <div class="flex justify-between items-center p-4 hover:bg-gray-50">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 flex items-center justify-center text-white font-bold text-sm">
                            {{ substr($customer->name, 0, 2) }}
                        </div>
                        <div>
                            <p class="font-medium text-gray-800">{{ $customer->name }}</p>
                            <p class="text-xs text-gray-500">{{ $customer->orders_count }} orders</p>
                        </div>
                    </div>
                    <p class="font-semibold text-green-600">{{ \App\Support\Money::format($customer->orders_sum_total_amount ?? 0) }}</p>
                </div>
                @endforeach
            </div>
        </div>
        
        <!-- Recent Orders -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-white">
                <h3 class="text-lg font-semibold text-gray-800">Recent Orders</h3>
            </div>
            <div class="divide-y divide-gray-200">
                @foreach($recentOrders as $order)
                <div class="flex justify-between items-center p-4 hover:bg-gray-50">
                    <div>
                        <p class="font-medium text-gray-800">{{ $order->customer->name }}</p>
                        <p class="text-xs text-gray-500">{{ $order->order_number }}</p>
                    </div>
                    <div class="text-right">
                        <p class="font-semibold text-green-600">{{ \App\Support\Money::format($order->total_amount) }}</p>
                        <p class="text-xs text-gray-500">{{ $order->created_at->format('d M Y') }}</p>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        
    </div>
    
    <!-- Report Links -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <a href="{{ route('reports.sales') }}" class="bg-blue-600 hover:bg-blue-700 text-white p-5 rounded-xl shadow-lg text-center transition">
            <i class="fas fa-chart-line text-3xl mb-2 block"></i>
            <h3 class="text-lg font-semibold">Sales Report</h3>
            <p class="text-sm text-blue-100 mt-1">View detailed sales reports</p>
        </a>
        <a href="{{ route('reports.payments') }}" class="bg-green-600 hover:bg-green-700 text-white p-5 rounded-xl shadow-lg text-center transition">
            <i class="fas fa-credit-card text-3xl mb-2 block"></i>
            <h3 class="text-lg font-semibold">Payment Report</h3>
            <p class="text-sm text-green-100 mt-1">View payment transactions</p>
        </a>
        <a href="{{ route('reports.customers') }}" class="bg-purple-600 hover:bg-purple-700 text-white p-5 rounded-xl shadow-lg text-center transition">
            <i class="fas fa-users text-3xl mb-2 block"></i>
            <h3 class="text-lg font-semibold">Customer Report</h3>
            <p class="text-sm text-purple-100 mt-1">View customer analytics</p>
        </a>
        <a href="{{ route('reports.outstanding') }}" class="bg-red-600 hover:bg-red-700 text-white p-5 rounded-xl shadow-lg text-center transition">
            <i class="fas fa-wallet text-3xl mb-2 block"></i>
            <h3 class="text-lg font-semibold">Outstanding Baqaya</h3>
            <p class="text-sm text-red-100 mt-1">Aging: Current, 31–60, 61–90, 90+</p>
        </a>
        <a href="{{ route('reports.staff') }}" class="bg-amber-600 hover:bg-amber-700 text-white p-5 rounded-xl shadow-lg text-center transition">
            <i class="fas fa-user-check text-3xl mb-2 block"></i>
            <h3 class="text-lg font-semibold">Staff Performance</h3>
            <p class="text-sm text-amber-100 mt-1">Orders completed and commissions</p>
        </a>
        <a href="{{ route('reports.inventory') }}" class="bg-teal-600 hover:bg-teal-700 text-white p-5 rounded-xl shadow-lg text-center transition">
            <i class="fas fa-boxes text-3xl mb-2 block"></i>
            <h3 class="text-lg font-semibold">Inventory Valuation</h3>
            <p class="text-sm text-teal-100 mt-1">Stock value and low-stock items</p>
        </a>
    </div>
    
</div>

@endsection