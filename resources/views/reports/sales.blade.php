@extends('layouts.master')

@section('title', 'Sales Report - Tailor Management System')
@section('page_title', 'Sales Report')
@section('page_subtitle', 'View detailed sales analytics')

@section('content')

<div class="space-y-6">
    
    <!-- Filter Form -->
    <div class="bg-white rounded-xl shadow-lg p-4">
        <form method="GET" action="{{ route('reports.sales') }}" class="flex flex-wrap gap-4 items-end">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="border rounded-lg px-3 py-2">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="border rounded-lg px-3 py-2">
            </div>
            <div>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg">Filter</button>
                <a href="{{ route('reports.sales') }}" class="bg-gray-500 text-white px-4 py-2 rounded-lg ml-2">Reset</a>
                <a href="{{ route('reports.sales.export', request()->query()) }}" class="bg-green-600 text-white px-4 py-2 rounded-lg ml-2">
                    <i class="fas fa-download mr-1"></i> Export CSV
                </a>
            </div>
        </form>
    </div>
    
    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-blue-500">
            <p class="text-xs text-gray-500 uppercase">Total Orders</p>
            <p class="text-2xl font-bold text-gray-800">{{ $summary['total_orders'] }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-green-500">
            <p class="text-xs text-gray-500 uppercase">Total Revenue</p>
            <p class="text-2xl font-bold text-green-600">PKR {{ number_format($summary['total_revenue'], 0) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-purple-500">
            <p class="text-xs text-gray-500 uppercase">Total Paid</p>
            <p class="text-2xl font-bold text-purple-600">PKR {{ number_format($summary['total_paid'], 0) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-orange-500">
            <p class="text-xs text-gray-500 uppercase">Average Order Value</p>
            <p class="text-2xl font-bold text-orange-600">PKR {{ number_format($summary['avg_order_value'], 0) }}</p>
        </div>
    </div>
    
    <!-- Orders Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Order #</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Customer</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Date</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">Total</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">Paid</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">Due</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($orders as $order)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-3 font-mono text-sm">{{ $order->order_number }}</td>
                        <td class="px-6 py-3">{{ $order->customer->name }}</td>
                        <td class="px-6 py-3">{{ $order->created_at->format('d M Y') }}</td>
                        <td class="px-6 py-3 text-right font-semibold">PKR {{ number_format($order->total_amount, 0) }}</td>
                        <td class="px-6 py-3">
                            <span class="px-2 py-1 text-xs rounded-full {{ $order->status_badge }}">
                                {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                            </span>
                        </td>
                        <td class="px-6 py-3 text-right text-green-600">PKR {{ number_format($order->paid_amount, 0) }}</td>
                        <td class="px-6 py-3 text-right text-red-600">PKR {{ number_format($order->remaining_amount, 0) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                            No orders found for this period
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    
    {{ $orders->links() }}
    
</div>

@endsection