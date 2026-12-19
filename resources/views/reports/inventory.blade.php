@extends('layouts.master')

@section('title', 'Inventory Valuation Report - Bespoke Tailor')
@section('page_title', 'Inventory Valuation Report')
@section('page_subtitle', 'Stock quantity multiplied by cost and sale prices')

@section('content')
<div class="space-y-6">
    @include('reports._filters', ['action' => route('reports.inventory'), 'exportRoute' => 'reports.inventory.export', 'showDates' => false, 'showLowStock' => true])

    <div class="hidden print:block">
        <h2 class="text-xl font-bold">Inventory Valuation Report</h2>
        <p class="text-sm">{{ $branch?->name ?? 'All Branches' }} · As of {{ now()->format('d M Y') }}</p>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-blue-500"><p class="text-xs text-gray-500 uppercase">Items</p><p class="text-2xl font-bold text-gray-800">{{ $summary['items'] }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-red-500"><p class="text-xs text-gray-500 uppercase">Low Stock</p><p class="text-2xl font-bold text-red-600">{{ $summary['low_stock'] }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-amber-500"><p class="text-xs text-gray-500 uppercase">Cost Value</p><p class="text-xl font-bold text-amber-600">{{ \App\Support\Money::format($summary['cost_value']) }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-emerald-500"><p class="text-xs text-gray-500 uppercase">Sale Value</p><p class="text-xl font-bold text-emerald-600">{{ \App\Support\Money::format($summary['sale_value']) }}</p></div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="table-wrap">
            <table class="w-full text-sm">
                <thead class="bg-gray-50"><tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500">Item</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 col-med">Branch</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500">Quantity</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 col-low">Cost Price</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 col-med">Cost Value</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 col-low">Sale Price</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 col-med">Sale Value</th>
                    <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500">Stock</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($items as $row)
                    @php $item = $row['item']; @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3"><div class="font-semibold text-gray-900">{{ $item->name }}</div><div class="text-xs text-gray-500">{{ $item->sku ?? '' }} · {{ ucfirst($item->category) }}</div></td>
                        <td class="px-5 py-3 col-med">{{ $item->branch?->name ?? '-' }}</td>
                        <td class="px-5 py-3 text-right">{{ rtrim(rtrim(number_format($item->quantity, 2, '.', ''), '0'), '.') }} {{ $item->unit }}</td>
                        <td class="px-5 py-3 text-right col-low">{{ \App\Support\Money::format($item->cost_price) }}</td>
                        <td class="px-5 py-3 text-right font-semibold col-med">{{ \App\Support\Money::format($row['cost_value']) }}</td>
                        <td class="px-5 py-3 text-right col-low">{{ \App\Support\Money::format($item->sale_price) }}</td>
                        <td class="px-5 py-3 text-right col-med">{{ \App\Support\Money::format($row['sale_value']) }}</td>
                        <td class="px-5 py-3 text-center">@if($row['is_low_stock'])<span class="px-2 py-1 rounded-full bg-red-100 text-red-700 text-xs font-semibold">Low</span>@else<span class="px-2 py-1 rounded-full bg-emerald-100 text-emerald-700 text-xs font-semibold">OK</span>@endif</td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="px-5 py-12 text-center text-gray-500">No inventory items found</td></tr>
                    @endforelse
                </tbody>
                <tfoot class="bg-gray-50 font-bold"><tr>
                    <td colspan="4" class="px-5 py-3 text-right">Total Value</td>
                    <td class="px-5 py-3 text-right">{{ \App\Support\Money::format($summary['cost_value']) }}</td>
                    <td></td>
                    <td class="px-5 py-3 text-right">{{ \App\Support\Money::format($summary['sale_value']) }}</td>
                    <td></td>
                </tr></tfoot>
            </table>
        </div>
    </div>
    <div class="no-print">{{ $items->links() }}</div>
</div>
@endsection
