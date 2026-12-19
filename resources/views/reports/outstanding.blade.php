@extends('layouts.master')

@section('title', 'Outstanding Baqaya Report - Bespoke Tailor')
@section('page_title', 'Outstanding Baqaya Report')
@section('page_subtitle', 'Customer balances with aging — totals from the customer ledger')

@section('content')
<div class="space-y-6">
    @include('reports._filters', ['action' => route('reports.outstanding'), 'exportRoute' => 'reports.outstanding.export', 'showDates' => false, 'showSearch' => true])

    <div class="hidden print:block">
        <h2 class="text-xl font-bold">Outstanding Baqaya Report</h2>
        <p class="text-sm">{{ $branch?->name ?? 'All Branches' }} · As of {{ now()->format('d M Y') }}</p>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="bg-[#141418] text-white rounded-xl shadow-sm p-4"><p class="text-xs text-amber-300 uppercase">Total Outstanding</p><p class="text-2xl font-bold">{{ \App\Support\Money::format($totals['outstanding']) }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-emerald-500"><p class="text-xs text-gray-500 uppercase">Current (0–30)</p><p class="text-xl font-bold text-emerald-600">{{ \App\Support\Money::format($totals['aging']['current']) }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-amber-500"><p class="text-xs text-gray-500 uppercase">31–60 Days</p><p class="text-xl font-bold text-amber-600">{{ \App\Support\Money::format($totals['aging']['days_31_60']) }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-orange-500"><p class="text-xs text-gray-500 uppercase">61–90 Days</p><p class="text-xl font-bold text-orange-600">{{ \App\Support\Money::format($totals['aging']['days_61_90']) }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-red-500"><p class="text-xs text-gray-500 uppercase">Over 90 Days</p><p class="text-xl font-bold text-red-600">{{ \App\Support\Money::format($totals['aging']['over_90']) }}</p></div>
        <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-teal-500"><p class="text-xs text-gray-500 uppercase">Advance Credit</p><p class="text-xl font-bold text-teal-600">{{ \App\Support\Money::format($totals['advance']) }}</p></div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="table-wrap">
            <table class="w-full text-sm">
                <thead class="bg-gray-50"><tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500">Customer</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 col-low">Opening</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 col-med">Billed</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 col-med">Paid</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500">Outstanding</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 col-med">Current</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 col-low">31–60</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 col-low">61–90</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 col-low">90+</th>
                    <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 no-print">Action</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($rows as $row)
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-3">
                            <div class="font-semibold text-gray-900">{{ $row['customer']->name }}</div>
                            <div class="text-xs text-gray-500">{{ $row['customer']->phone ?? '' }}</div>
                            @if($row['advance_paisa'] > 0)<div class="text-xs text-teal-600 font-semibold">Advance {{ \App\Support\Money::format($row['advance']) }}</div>@endif
                        </td>
                        <td class="px-5 py-3 text-right col-low">{{ \App\Support\Money::format($row['opening']) }}</td>
                        <td class="px-5 py-3 text-right col-med">{{ \App\Support\Money::format($row['billed']) }}</td>
                        <td class="px-5 py-3 text-right text-green-600 col-med">{{ \App\Support\Money::format($row['paid']) }}</td>
                        <td class="px-5 py-3 text-right font-bold text-red-600">{{ \App\Support\Money::format($row['outstanding']) }}</td>
                        <td class="px-5 py-3 text-right col-med">{{ \App\Support\Money::format($row['aging']['current']) }}</td>
                        <td class="px-5 py-3 text-right col-low">{{ \App\Support\Money::format($row['aging']['days_31_60']) }}</td>
                        <td class="px-5 py-3 text-right col-low">{{ \App\Support\Money::format($row['aging']['days_61_90']) }}</td>
                        <td class="px-5 py-3 text-right col-low">{{ \App\Support\Money::format($row['aging']['over_90']) }}</td>
                        <td class="px-5 py-3 text-center no-print whitespace-nowrap">
                            <a href="{{ route('customers.ledger', $row['customer']) }}" class="text-amber-700 hover:underline text-xs font-semibold">Ledger</a>
                            @php $wa = $row['customer']->whatsapp_number ?: $row['customer']->phone; @endphp
                            @if($wa && $row['outstanding_paisa'] > 0)
                            <a href="https://wa.me/{{ preg_replace('/\D+/', '', $wa) }}?text={{ urlencode('Assalamualaikum ' . $row['customer']->name . ', your outstanding balance is ' . \App\Support\Money::format($row['outstanding']) . '. Please arrange payment. Thank you.') }}" target="_blank" class="ml-2 text-emerald-600 hover:underline text-xs font-semibold">WhatsApp</a>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="10" class="px-5 py-12 text-center text-gray-500">No outstanding balances found</td></tr>
                    @endforelse
                </tbody>
                <tfoot class="bg-gray-50 font-bold"><tr>
                    <td class="px-5 py-3 text-right">Totals</td>
                    <td class="px-5 py-3 text-right col-low">{{ \App\Support\Money::format(\App\Support\Money::fromPaisa($totals['opening_paisa'])) }}</td>
                    <td class="px-5 py-3 text-right col-med">{{ \App\Support\Money::format(\App\Support\Money::fromPaisa($totals['billed_paisa'])) }}</td>
                    <td class="px-5 py-3 text-right col-med">{{ \App\Support\Money::format(\App\Support\Money::fromPaisa($totals['paid_paisa'])) }}</td>
                    <td class="px-5 py-3 text-right">{{ \App\Support\Money::format($totals['outstanding']) }}</td>
                    <td class="px-5 py-3 text-right col-med">{{ \App\Support\Money::format($totals['aging']['current']) }}</td>
                    <td class="px-5 py-3 text-right col-low">{{ \App\Support\Money::format($totals['aging']['days_31_60']) }}</td>
                    <td class="px-5 py-3 text-right col-low">{{ \App\Support\Money::format($totals['aging']['days_61_90']) }}</td>
                    <td class="px-5 py-3 text-right col-low">{{ \App\Support\Money::format($totals['aging']['over_90']) }}</td>
                    <td class="no-print"></td>
                </tr></tfoot>
            </table>
        </div>
    </div>
    <div class="no-print">{{ $rows->links() }}</div>
</div>
@endsection
