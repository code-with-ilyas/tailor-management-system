@extends('layouts.master')

@section('title', 'Staff Performance Report - Bespoke Tailor')
@section('page_title', 'Staff Performance Report')
@section('page_subtitle', 'Delivered orders, suits and commissions by staff member')

@section('content')
<div class="space-y-6">
    @include('reports._filters', ['action' => route('reports.staff'), 'exportRoute' => 'reports.staff.export'])

    <div class="hidden print:block">
        <h2 class="text-xl font-bold">Staff Performance Report</h2>
        <p class="text-sm">{{ $branch?->name ?? 'All Branches' }} · {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} – {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}</p>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-blue-500"><p class="text-xs text-gray-500 uppercase">Orders Completed</p><p class="text-2xl font-bold text-gray-800">{{ $summary['completed_orders'] }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-purple-500"><p class="text-xs text-gray-500 uppercase">Suits</p><p class="text-2xl font-bold text-purple-600">{{ $summary['suits'] }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-amber-500"><p class="text-xs text-gray-500 uppercase">Commission Earned</p><p class="text-xl font-bold text-amber-600">{{ \App\Support\Money::format($summary['commission_earned']) }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-emerald-500"><p class="text-xs text-gray-500 uppercase">Commission Paid</p><p class="text-xl font-bold text-emerald-600">{{ \App\Support\Money::format($summary['commission_paid']) }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-red-500"><p class="text-xs text-gray-500 uppercase">Pending Now</p><p class="text-xl font-bold text-red-600">{{ \App\Support\Money::format($summary['commission_pending']) }}</p></div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="table-wrap">
            <table class="w-full text-sm">
                <thead class="bg-gray-50"><tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500">Staff</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 col-med">Role</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 col-low">Orders Completed</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 col-med">Suits</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500">Commission Earned</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 col-med">Paid</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500">Pending</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($rows as $row)
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3 font-semibold text-gray-900">{{ $row['user']->name }}</td>
                        <td class="px-5 py-3 capitalize col-med">{{ str_replace('_', ' ', $row['user']->role) }}</td>
                        <td class="px-5 py-3 text-right font-bold col-low">{{ $row['completed_orders'] }}</td>
                        <td class="px-5 py-3 text-right col-med">{{ $row['suits'] }}</td>
                        <td class="px-5 py-3 text-right">{{ \App\Support\Money::format($row['commission_earned']) }}</td>
                        <td class="px-5 py-3 text-right text-emerald-600 col-med">{{ \App\Support\Money::format($row['commission_paid']) }}</td>
                        <td class="px-5 py-3 text-right text-amber-700">{{ \App\Support\Money::format($row['commission_pending']) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="px-5 py-12 text-center text-gray-500">No staff found</td></tr>
                    @endforelse
                </tbody>
                <tfoot class="bg-gray-50 font-bold"><tr>
                    <td colspan="2" class="px-5 py-3 text-right">Totals</td>
                    <td class="px-5 py-3 text-right">{{ $summary['completed_orders'] }}</td>
                    <td class="px-5 py-3 text-right">{{ $summary['suits'] }}</td>
                    <td class="px-5 py-3 text-right">{{ \App\Support\Money::format($summary['commission_earned']) }}</td>
                    <td class="px-5 py-3 text-right">{{ \App\Support\Money::format($summary['commission_paid']) }}</td>
                    <td class="px-5 py-3 text-right">{{ \App\Support\Money::format($summary['commission_pending']) }}</td>
                </tr></tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
