@extends('layouts.master')

@section('title', 'Customer Report - Tailor Management System')
@section('page_title', 'Customer Report')
@section('page_subtitle', 'View customer analytics and insights')

@section('content')

<div class="space-y-6">
    @include('reports._filters', ['action' => route('reports.customers'), 'showDates' => false])
    
    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-blue-500">
            <p class="text-xs text-gray-500 uppercase">Total Customers</p>
            <p class="text-2xl font-bold text-gray-800">{{ $summary['total_customers'] }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-green-500">
            <p class="text-xs text-gray-500 uppercase">Active Customers</p>
            <p class="text-2xl font-bold text-green-600">{{ $summary['active_customers'] }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-purple-500">
            <p class="text-xs text-gray-500 uppercase">Total Revenue</p>
            <p class="text-2xl font-bold text-purple-600">{{ \App\Support\Money::format($summary['total_revenue']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-orange-500">
            <p class="text-xs text-gray-500 uppercase">Average per Customer</p>
            <p class="text-2xl font-bold text-orange-600">{{ \App\Support\Money::format($summary['avg_per_customer']) }}</p>
        </div>
    </div>
    
    <!-- Customers Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="table-wrap">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 col-med">#</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Customer Name</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 col-med">Phone</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 col-low">City</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500">Orders</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">Total Spent</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 col-low">Joined</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($customers as $index => $customer)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-3 text-sm text-gray-500 col-med">{{ $customers->firstItem() + $index }}</td>
                        <td class="px-6 py-3">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 flex items-center justify-center">
                                    <span class="text-xs font-bold text-white">{{ substr($customer->name, 0, 2) }}</span>
                                </div>
                                <span class="font-medium text-gray-800">{{ $customer->name }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-3 text-sm text-gray-600 col-med">{{ $customer->phone ?? '-' }}</td>
                        <td class="px-6 py-3 text-sm text-gray-600 col-low">{{ $customer->city ?? '-' }}</td>
                        <td class="px-6 py-3 text-center">
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                {{ $customer->orders_count }} orders
                            </span>
                        </td>
                        <td class="px-6 py-3 text-right font-semibold text-green-600">{{ \App\Support\Money::format($customer->orders_sum_total_amount ?? 0) }}</td>
                        <td class="px-6 py-3 text-sm text-gray-500 col-low">{{ $customer->created_at->format('d M Y') }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                            No customers found
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    
    {{ $customers->links() }}
    
</div>

@endsection