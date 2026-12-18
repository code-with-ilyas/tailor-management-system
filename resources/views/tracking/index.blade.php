@extends('layouts.master')

@section('title', 'Main Tracking (A-F) - ' . ($activeBranch->name ?? 'Bespoke Tailor'))
@section('page_title', 'Main Order Tracking (A to F)')
@section('page_subtitle', 'Cutting, Tailor Assignment, Progress, Ready WhatsApp Alerts & Late Orders')

@section('content')
@php
    $currency = $activeBranch->currency_symbol ?? 'PKR';
    $tabs = [
        'A' => ['label' => 'A) Cutting', 'count' => $cuttingOrders->count(), 'icon' => 'fa-cut'],
        'B' => ['label' => 'B) Tailor Ke Paas', 'count' => $tailorOrders->count(), 'icon' => 'fa-user-tie'],
        'C' => ['label' => 'C) Under Work', 'count' => $underWorkOrders->count(), 'icon' => 'fa-tasks'],
        'D' => ['label' => 'D) Ready Suits', 'count' => $readyOrders->count(), 'icon' => 'fa-check-circle'],
        'E' => ['label' => 'E) Pending / Late', 'count' => $lateOrders->count(), 'icon' => 'fa-exclamation-triangle'],
        'F' => ['label' => 'F) Tracking Search', 'count' => $searchResults->count(), 'icon' => 'fa-search'],
    ];
@endphp

<div class="space-y-6">

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
            <i class="fas fa-check-circle text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Top Search & Tab Bar -->
    <div class="bg-[#141418] text-white rounded-2xl p-5 border border-amber-500/20 space-y-4">
        <form method="GET" action="{{ route('tracking.index') }}" class="flex flex-col sm:flex-row gap-3">
            <input type="hidden" name="tab" value="{{ $search !== '' ? 'F' : $tab }}">
            <div class="flex-1 relative">
                <i class="fas fa-search absolute left-3.5 top-3.5 text-amber-400 text-sm"></i>
                <input type="text" name="search" value="{{ $search }}" placeholder="Search by Customer Name, Phone, WhatsApp, or Order #..."
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white/10 border border-white/15 text-white placeholder-gray-400 text-sm focus:outline-none focus:border-amber-400">
            </div>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-bold text-sm hover:from-amber-400 hover:to-amber-500 transition">
                Search Stage
            </button>
            @if($search !== '')
                <a href="{{ route('tracking.index', ['tab' => $tab]) }}" class="px-4 py-2.5 rounded-xl bg-white/10 text-gray-300 text-sm hover:bg-white/20 text-center">Clear</a>
            @endif
        </form>

        <!-- A to F Tabs -->
        <div class="flex flex-wrap gap-2">
            @foreach($tabs as $key => $info)
                <a href="{{ route('tracking.index', ['tab' => $key, 'search' => $search]) }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition {{ $tab === $key ? 'bg-amber-500 text-[#141418] shadow' : 'bg-white/5 text-gray-300 hover:bg-white/10' }}">
                    <i class="fas {{ $info['icon'] }}"></i>
                    <span>{{ $info['label'] }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] {{ $tab === $key ? 'bg-[#141418] text-amber-400' : 'bg-white/10 text-amber-300' }}">{{ $info['count'] }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <!-- A) CUTTING -->
    @if($tab === 'A')
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Order #</th>
                    <th class="px-5 py-3.5">Customer &amp; Suit Type</th>
                    <th class="px-5 py-3.5">Cutting Date</th>
                    <th class="px-5 py-3.5">Delivery Date</th>
                    <th class="px-5 py-3.5">Cutting Master &amp; Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($cuttingOrders as $order)
                <tr>
                    <td class="px-5 py-4 font-bold text-gray-900">
                        <a href="{{ route('orders.show', $order) }}" class="hover:text-amber-600">{{ $order->order_number }}</a>
                        @if($order->is_urgent)<span class="ml-1 px-2 py-0.5 text-[10px] bg-red-100 text-red-700 rounded-full font-bold">URGENT</span>@endif
                    </td>
                    <td class="px-5 py-4">
                        <div class="font-semibold text-gray-900">{{ $order->customer->name ?? 'N/A' }}</div>
                        <div class="text-xs text-gray-500">{{ $order->items->pluck('design_name')->implode(', ') ?: 'Custom Suit' }}</div>
                    </td>
                    <td class="px-5 py-4 text-gray-700">{{ $order->cutting_date?->format('d M Y') ?? 'Not started' }}</td>
                    <td class="px-5 py-4 text-gray-700">{{ $order->delivery_date?->format('d M Y') ?? '-' }}</td>
                    <td class="px-5 py-4">
                        <form action="{{ route('tracking.assign', $order) }}" method="POST" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <select name="cutting_master_id" class="px-2.5 py-1.5 border border-gray-200 rounded-lg text-xs">
                                <option value="">Select Cutter</option>
                                @foreach($cuttingMasters as $cm)
                                    <option value="{{ $cm->id }}" {{ $order->cutting_master_id == $cm->id ? 'selected' : '' }}>{{ $cm->name }}</option>
                                @endforeach
                            </select>
                            <select name="status" class="px-2.5 py-1.5 border border-gray-200 rounded-lg text-xs">
                                <option value="cutting" {{ $order->status === 'cutting' ? 'selected' : '' }}>In Cutting</option>
                                <option value="stitching">Move to Tailor</option>
                            </select>
                            <button type="submit" class="px-3 py-1.5 bg-[#141418] text-amber-400 rounded-lg text-xs font-semibold">Update</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-gray-500">No orders in Cutting stage.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @endif

    <!-- B) TAILOR KE PAAS -->
    @if($tab === 'B')
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Order #</th>
                    <th class="px-5 py-3.5">Customer</th>
                    <th class="px-5 py-3.5">Assigned Tailor</th>
                    <th class="px-5 py-3.5">Assigned / Expected Return</th>
                    <th class="px-5 py-3.5">Update Stitching</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($tailorOrders as $order)
                <tr>
                    <td class="px-5 py-4 font-bold"><a href="{{ route('orders.show', $order) }}" class="hover:text-amber-600">{{ $order->order_number }}</a></td>
                    <td class="px-5 py-4">
                        <div class="font-semibold">{{ $order->customer->name ?? 'N/A' }}</div>
                        <div class="text-xs text-gray-500">{{ $order->items->pluck('design_name')->implode(', ') }}</div>
                    </td>
                    <td class="px-5 py-4 font-medium text-indigo-700">{{ $order->tailor->name ?? 'Unassigned' }}</td>
                    <td class="px-5 py-4 text-xs text-gray-600">
                        <div>Assigned: {{ $order->tailor_assigned_date?->format('d M Y') ?? '-' }}</div>
                        <div>Expected: {{ $order->expected_return_date?->format('d M Y') ?? ($order->delivery_date?->format('d M Y') ?? '-') }}</div>
                    </td>
                    <td class="px-5 py-4">
                        <form action="{{ route('tracking.assign', $order) }}" method="POST" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <select name="tailor_id" class="px-2.5 py-1.5 border border-gray-200 rounded-lg text-xs">
                                <option value="">Select Tailor</option>
                                @foreach($tailors as $t)
                                    <option value="{{ $t->id }}" {{ $order->tailor_id == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                                @endforeach
                            </select>
                            <select name="status" class="px-2.5 py-1.5 border border-gray-200 rounded-lg text-xs">
                                <option value="stitching" selected>Stitching</option>
                                <option value="quality_check">Quality Check</option>
                                <option value="ready">Mark Ready</option>
                            </select>
                            <button type="submit" class="px-3 py-1.5 bg-[#141418] text-amber-400 rounded-lg text-xs font-semibold">Save</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-gray-500">No suits currently with tailors.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @endif

    <!-- C) UNDER WORK -->
    @if($tab === 'C')
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse($underWorkOrders as $order)
            @php
                $progress = match($order->status) {
                    'cutting' => 35,
                    'stitching' => 70,
                    'quality_check' => 90,
                    default => 20,
                };
            @endphp
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 space-y-3">
                <div class="flex justify-between items-start">
                    <div>
                        <a href="{{ route('orders.show', $order) }}" class="font-bold text-gray-900 hover:text-amber-600">{{ $order->order_number }}</a>
                        <p class="text-xs text-gray-500">{{ $order->customer->name ?? 'N/A' }} • Due: {{ $order->delivery_date?->format('d M Y') ?? '-' }}</p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-bold {{ $order->status_badge }}">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span>
                </div>
                <div>
                    <div class="flex justify-between text-xs text-gray-600 mb-1">
                        <span>Production Progress</span>
                        <span class="font-bold">{{ $progress }}%</span>
                    </div>
                    <div class="w-full h-2.5 bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-amber-500 to-amber-600 rounded-full" style="width: {{ $progress }}%"></div>
                    </div>
                </div>
                <div class="flex justify-between text-xs text-gray-500 pt-2 border-t border-gray-100">
                    <span>Cutter: <strong>{{ $order->cuttingMaster->name ?? 'Unassigned' }}</strong></span>
                    <span>Tailor: <strong>{{ $order->tailor->name ?? 'Unassigned' }}</strong></span>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl p-10 text-center text-gray-500">No orders currently under work.</div>
        @endforelse
    </div>
    @endif

    <!-- D) READY SUITS -->
    @if($tab === 'D')
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Order #</th>
                    <th class="px-5 py-3.5">Customer</th>
                    <th class="px-5 py-3.5">Ready Date</th>
                    <th class="px-5 py-3.5">Balance Due</th>
                    <th class="px-5 py-3.5 text-right">WhatsApp / Print / Deliver</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($readyOrders as $order)
                @php
                    $waPhone = preg_replace('/[^0-9]/', '', $order->customer->whatsapp_number ?: ($order->customer->phone ?? ''));
                    $waText = urlencode("Assalam-o-Alaikum {$order->customer->name}, your order {$order->order_number} at " . ($activeBranch->name ?? 'Bespoke Tailor') . " is READY for pickup/delivery! Remaining balance: {$currency} " . number_format($order->remaining_amount, 0));
                @endphp
                <tr>
                    <td class="px-5 py-4 font-bold"><a href="{{ route('orders.show', $order) }}" class="hover:text-amber-600">{{ $order->order_number }}</a></td>
                    <td class="px-5 py-4">
                        <div class="font-semibold">{{ $order->customer->name ?? 'N/A' }}</div>
                        <div class="text-xs text-gray-500">{{ $order->customer->phone ?? '' }}</div>
                    </td>
                    <td class="px-5 py-4 text-gray-700">{{ $order->ready_date?->format('d M Y') ?? $order->updated_at->format('d M Y') }}</td>
                    <td class="px-5 py-4 font-bold {{ $order->remaining_amount > 0 ? 'text-red-600' : 'text-emerald-600' }}">
                        {{ $currency }} {{ number_format($order->remaining_amount, 0) }}
                    </td>
                    <td class="px-5 py-4 text-right space-x-2">
                        @if($waPhone)
                            <a href="https://wa.me/{{ $waPhone }}?text={{ $waText }}" target="_blank" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">
                                <i class="fab fa-whatsapp"></i> Alert
                            </a>
                        @endif
                        <a href="{{ route('invoices.thermal', $order) }}" target="_blank" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-gray-100 text-gray-800 text-xs font-semibold hover:bg-gray-200">
                            <i class="fas fa-print"></i> Slip
                        </a>
                        <form action="{{ route('tracking.assign', $order) }}" method="POST" class="inline">
                            @csrf
                            <input type="hidden" name="status" value="delivered">
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#141418] text-amber-400 text-xs font-semibold hover:bg-gray-900">Deliver</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-gray-500">No ready suits awaiting delivery.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @endif

    <!-- E) PENDING / LATE -->
    @if($tab === 'E')
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Order #</th>
                    <th class="px-5 py-3.5">Customer</th>
                    <th class="px-5 py-3.5">Due Date</th>
                    <th class="px-5 py-3.5">Pending Days</th>
                    <th class="px-5 py-3.5">Delay Reason &amp; Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($lateOrders as $order)
                @php
                    $overdueDays = $order->delivery_date && $order->delivery_date->isPast() ? $order->delivery_date->diffInDays(now()) : 0;
                @endphp
                <tr class="{{ $overdueDays > 0 ? 'bg-red-50/40' : '' }}">
                    <td class="px-5 py-4 font-bold"><a href="{{ route('orders.show', $order) }}" class="hover:text-amber-600">{{ $order->order_number }}</a></td>
                    <td class="px-5 py-4">
                        <div class="font-semibold">{{ $order->customer->name ?? 'N/A' }}</div>
                        <div class="text-xs text-gray-500">{{ ucfirst($order->status) }}</div>
                    </td>
                    <td class="px-5 py-4 text-red-600 font-medium">{{ $order->delivery_date?->format('d M Y') ?? 'Not set' }}</td>
                    <td class="px-5 py-4">
                        @if($overdueDays > 0)
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-red-600 text-white">{{ $overdueDays }} Days Late</span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">Pending</span>
                        @endif
                    </td>
                    <td class="px-5 py-4">
                        <form action="{{ route('tracking.assign', $order) }}" method="POST" class="flex items-center gap-2">
                            @csrf
                            <input type="hidden" name="status" value="{{ $order->status }}">
                            <input type="text" name="delay_reason" value="{{ $order->delay_reason }}" placeholder="Reason for delay..." class="px-2.5 py-1.5 border border-gray-200 rounded-lg text-xs w-44">
                            <button type="submit" class="px-3 py-1.5 bg-[#141418] text-amber-400 rounded-lg text-xs font-semibold">Save</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-emerald-600">No pending or overdue orders.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @endif

    <!-- F) TRACKING SEARCH -->
    @if($tab === 'F')
    <div class="space-y-4">
        @forelse($searchResults as $order)
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-4">
                <div class="flex flex-wrap justify-between items-center gap-3">
                    <div>
                        <a href="{{ route('orders.show', $order) }}" class="text-lg font-bold text-gray-900 hover:text-amber-600">{{ $order->order_number }}</a>
                        <p class="text-xs text-gray-500">{{ $order->customer->name ?? 'N/A' }} ({{ $order->customer->phone ?? '' }})</p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-bold {{ $order->status_badge }}">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span>
                </div>
                <div class="border-t border-gray-100 pt-3">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-2">Stage History</p>
                    <div class="space-y-1.5 text-xs text-gray-600">
                        @forelse($order->statusLogs as $log)
                            <div>• <strong>{{ ucfirst(str_replace('_', ' ', $log->status)) }}</strong> — {{ $log->created_at->format('d M Y, h:i A') }} ({{ $log->changer->name ?? 'System' }}) {{ $log->notes ? '— ' . $log->notes : '' }}</div>
                        @empty
                            <div>Current stage: {{ ucfirst($order->status) }}</div>
                        @endforelse
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-10 text-center text-gray-500">
                Enter customer name, phone, WhatsApp, or order number above to view complete stage history.
            </div>
        @endforelse
    </div>
    @endif

</div>
@endsection
