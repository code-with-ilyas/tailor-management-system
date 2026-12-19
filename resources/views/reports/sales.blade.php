@extends('layouts.master')

@section('title', 'Sales Report - Bespoke Tailor')
@section('page_title', 'Sales Report')
@section('page_subtitle', 'Orders and revenue by date range and branch')

@section('content')
<div class="space-y-6">
    @include('reports._filters', ['action' => route('reports.sales'), 'exportRoute' => 'reports.sales.export'])

    <div class="hidden print:block">
        <h2 class="text-xl font-bold">Sales Report</h2>
        <p class="text-sm">{{ $branch?->name ?? 'All Branches' }} · {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} – {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-blue-500"><p class="text-xs text-gray-500 uppercase">Total Orders</p><p class="text-2xl font-bold text-gray-800">{{ $summary['total_orders'] }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-green-500"><p class="text-xs text-gray-500 uppercase">Revenue</p><p class="text-2xl font-bold text-green-600">{{ \App\Support\Money::format($summary['total_revenue']) }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-purple-500"><p class="text-xs text-gray-500 uppercase">Paid (in period)</p><p class="text-2xl font-bold text-purple-600">{{ \App\Support\Money::format($summary['total_paid']) }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-red-500"><p class="text-xs text-gray-500 uppercase">Due on Orders</p><p class="text-2xl font-bold text-red-600">{{ \App\Support\Money::format($summary['total_due']) }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-orange-500"><p class="text-xs text-gray-500 uppercase">Avg Order Value</p><p class="text-2xl font-bold text-orange-600">{{ \App\Support\Money::format($summary['avg_order_value']) }}</p></div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="table-wrap">
            <table class="w-full text-sm">
                <thead class="bg-gray-50"><tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500">Order #</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500">Customer</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 col-low">Branch</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 col-med">Date</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500">Total</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500">Status</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 col-med">Paid</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500">Due</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($orders as $order)
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3 font-mono">{{ $order->order_number }}</td>
                        <td class="px-5 py-3">{{ $order->customer?->name ?? $order->guest_name ?? '-' }}</td>
                        <td class="px-5 py-3 col-low">{{ $order->branch?->name ?? '-' }}</td>
                        <td class="px-5 py-3 col-med">{{ \Carbon\Carbon::parse($order->order_date ?: $order->created_at)->format('d M Y') }}</td>
                        <td class="px-5 py-3 text-right font-semibold">{{ \App\Support\Money::format($order->total_amount) }}</td>
                        <td class="px-5 py-3"><span class="px-2 py-1 text-xs rounded-full {{ $order->status_badge }}">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span></td>
                        <td class="px-5 py-3 text-right text-green-600 col-med">{{ \App\Support\Money::format($order->paid_amount) }}</td>
                        <td class="px-5 py-3 text-right text-red-600">{{ \App\Support\Money::format($order->remaining_amount) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="px-5 py-12 text-center text-gray-500">No orders found for this period</td></tr>
                    @endforelse
                </tbody>
                <tfoot class="bg-gray-50 font-bold"><tr>
                    <td colspan="4" class="px-5 py-3 text-right">Revenue (non-cancelled)</td>
                    <td class="px-5 py-3 text-right">{{ \App\Support\Money::format($summary['total_revenue']) }}</td>
                    <td></td>
                    <td class="px-5 py-3 text-right">{{ \App\Support\Money::format($summary['total_paid']) }}</td>
                    <td class="px-5 py-3 text-right">{{ \App\Support\Money::format($summary['total_due']) }}</td>
                </tr></tfoot>
            </table>
        </div>
    </div>
    <div class="no-print">{{ $orders->links() }}</div>
</div>
@endsection
