@extends('layouts.master')

@section('title', 'Dashboard - ' . ($activeBranch->name ?? 'Tailor POS'))
@section('page_title', 'Executive Dashboard')
@section('page_subtitle', 'Real-time overview for ' . ($activeBranch->name ?? 'All Shops'))

@section('content')
@php
    $currency = $activeBranch->currency_symbol ?? 'PKR';
@endphp

<div class="space-y-6">

    <!-- Clickable Real-DB KPI Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        <a href="{{ route('orders.index', ['from_date' => now()->toDateString(), 'to_date' => now()->toDateString()]) }}"
           class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm stat-card border-l-4 border-l-amber-500 block">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Total Today</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $totalTodayOrders }}</p>
                    <p class="text-[11px] text-amber-600 font-medium mt-0.5">{{ $currency }} {{ number_format($todayIncome, 0) }} rec.</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="fas fa-calendar-day"></i>
                </div>
            </div>
        </a>

        <a href="{{ route('orders.index', ['status' => 'cutting']) }}"
           class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm stat-card border-l-4 border-l-purple-500 block">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Cutting</p>
                    <p class="text-2xl font-bold text-purple-600 mt-1">{{ $cuttingOrders }}</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                    <i class="fas fa-cut"></i>
                </div>
            </div>
        </a>

        <a href="{{ route('orders.index', ['status' => 'stitching']) }}"
           class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm stat-card border-l-4 border-l-indigo-500 block">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Tailor Work</p>
                    <p class="text-2xl font-bold text-indigo-600 mt-1">{{ $tailorWorkOrders }}</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i class="fas fa-user-tie"></i>
                </div>
            </div>
        </a>

        <a href="{{ route('orders.index', ['status' => 'ready']) }}"
           class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm stat-card border-l-4 border-l-emerald-500 block">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Ready Suits</p>
                    <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $readyOrders }}</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
        </a>

        <a href="{{ route('orders.index', ['late' => 1]) }}"
           class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm stat-card border-l-4 border-l-red-500 block">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Pending / Late</p>
                    <p class="text-2xl font-bold text-red-600 mt-1">{{ $pendingLateOrders }}</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-red-50 text-red-600 flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
            </div>
        </a>
    </div>

    <!-- Second Row Clickable Financial & Volume Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('orders.index', ['status' => 'delivered']) }}" class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm stat-card block">
            <p class="text-xs font-medium text-gray-500">Delivered Orders</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">{{ $deliveredOrders }}</p>
        </a>

        <a href="{{ route('orders.index') }}" class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm stat-card block">
            <p class="text-xs font-medium text-gray-500">Total Orders</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">{{ $totalOrders }}</p>
        </a>

        <a href="{{ route('payments.index') }}" class="bg-[#141418] text-white rounded-2xl p-4 border border-amber-500/30 shadow-sm stat-card block">
            <p class="text-xs font-medium text-amber-300">Total Income Collected</p>
            <p class="text-2xl font-bold text-white mt-1">{{ $currency }} {{ number_format($totalIncome, 0) }}</p>
        </a>

        <a href="{{ route('orders.index', ['payment_status' => 'unpaid']) }}" class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm stat-card block">
            <p class="text-xs font-medium text-gray-500">Receivable / Expenses</p>
            <p class="text-lg font-bold text-red-600 mt-1">{{ $currency }} {{ number_format($totalPendingAmount, 0) }}</p>
            <p class="text-[11px] text-gray-400">Expenses: {{ $currency }} {{ number_format($totalExpenses, 0) }}</p>
        </a>
    </div>

    @if(($lowStockCount ?? 0) > 0)
    <a href="{{ route('inventory.index', ['low_stock' => 1]) }}" class="block bg-red-50 border border-red-200 rounded-2xl p-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <i class="fas fa-exclamation-triangle text-red-500 text-xl"></i>
                <div>
                    <div class="font-bold text-red-700">{{ $lowStockCount }} item(s) low on stock</div>
                    <div class="text-xs text-red-500">{{ $lowStockItems->map(fn($i) => $i->name . ' (' . $i->quantity . ' ' . $i->unit . ')')->implode(', ') }}</div>
                </div>
            </div>
            <span class="text-xs font-semibold text-red-600">View Inventory <i class="fas fa-arrow-right ml-1"></i></span>
        </div>
    </a>
    @endif

    <!-- Sales Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-gray-900">Daily Sales (Last 7 Days)</h3>
                <span class="text-xs text-amber-600 font-semibold">{{ $currency }}</span>
            </div>
            <canvas id="dailySalesChart" height="140"></canvas>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-gray-900">Monthly Sales (Last 6 Months)</h3>
                <span class="text-xs text-amber-600 font-semibold">{{ $currency }}</span>
            </div>
            <canvas id="monthlySalesChart" height="140"></canvas>
        </div>
    </div>

    <!-- Tailor Workload & Pending/Late Alerts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Tailor Workload -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <h3 class="font-bold text-gray-900 mb-4 flex items-center gap-2">
                <i class="fas fa-tasks text-amber-600"></i> Tailor &amp; Cutting Workload
            </h3>
            @if($tailorWorkload->isNotEmpty())
                <div class="space-y-3">
                    @foreach($tailorWorkload as $staff)
                    <div class="flex items-center justify-between p-3 rounded-xl bg-gray-50">
                        <div>
                            <p class="font-semibold text-sm text-gray-900">{{ $staff->name }}</p>
                            <p class="text-xs text-gray-500 capitalize">{{ $staff->role }}</p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#141418] text-amber-400">
                            {{ $staff->active_suits }} Active Suits
                        </span>
                    </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-500 py-6 text-center">No active tailors or cutting masters assigned yet.</p>
            @endif
        </div>

        <!-- Pending / Late Alerts -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-bell text-red-500"></i> Overdue / Late Alerts
                </h3>
                <a href="{{ route('orders.index', ['late' => 1]) }}" class="text-xs text-amber-600 font-semibold hover:underline">View All</a>
            </div>
            @if($lateAlerts->isNotEmpty())
                <div class="space-y-3">
                    @foreach($lateAlerts as $late)
                    <a href="{{ route('orders.show', $late) }}" class="flex items-center justify-between p-3 rounded-xl bg-red-50/70 border border-red-100 hover:bg-red-50 transition">
                        <div>
                            <p class="font-semibold text-sm text-gray-900">{{ $late->order_number }} — {{ $late->customer->name ?? 'Customer' }}</p>
                            <p class="text-xs text-red-600">Due: {{ $late->delivery_date?->format('d M Y') }} ({{ $late->delivery_date?->diffInDays(now()) }} days overdue)</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-red-600 text-white uppercase">{{ $late->status }}</span>
                    </a>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-emerald-600 py-6 text-center"><i class="fas fa-check-circle mr-1"></i> No overdue orders right now.</p>
            @endif
        </div>
    </div>

    <!-- Recent Orders & Recent Transactions -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-gray-900">Recent Orders</h3>
                <a href="{{ route('orders.index') }}" class="text-xs text-amber-600 font-semibold hover:underline">All Orders</a>
            </div>
            <div class="divide-y divide-gray-100">
                @forelse($recentOrders as $order)
                <div class="py-3 flex items-center justify-between text-sm">
                    <div>
                        <a href="{{ route('orders.show', $order) }}" class="font-semibold text-gray-900 hover:text-amber-600">{{ $order->order_number }}</a>
                        <p class="text-xs text-gray-500">{{ $order->customer->name ?? 'N/A' }} • {{ $order->order_date?->format('d M Y') }}</p>
                    </div>
                    <div class="text-right">
                        <p class="font-bold text-gray-900">{{ $currency }} {{ number_format($order->total_amount, 0) }}</p>
                        <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $order->status_badge }}">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span>
                    </div>
                </div>
                @empty
                <p class="text-sm text-gray-500 py-6 text-center">No recent orders.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-gray-900">Recent Transactions</h3>
                <a href="{{ route('payments.index') }}" class="text-xs text-amber-600 font-semibold hover:underline">All Payments</a>
            </div>
            <div class="divide-y divide-gray-100">
                @forelse($recentPayments as $payment)
                <div class="py-3 flex items-center justify-between text-sm">
                    <div>
                        <p class="font-semibold text-gray-900">{{ $payment->customer->name ?? 'Customer' }}</p>
                        <p class="text-xs text-gray-500">{{ $payment->order->order_number ?? '-' }} • {{ ucfirst($payment->payment_method) }}</p>
                    </div>
                    <div class="text-right">
                        <p class="font-bold text-emerald-600">+ {{ $currency }} {{ number_format($payment->amount, 0) }}</p>
                        <p class="text-[11px] text-gray-400">{{ $payment->payment_date?->format('d M Y') }}</p>
                    </div>
                </div>
                @empty
                <p class="text-sm text-gray-500 py-6 text-center">No recent payments.</p>
                @endforelse
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    new Chart(document.getElementById('dailySalesChart'), {
        type: 'bar',
        data: {
            labels: @json($dailyLabels),
            datasets: [{
                label: 'Sales ({{ $currency }})',
                data: @json($dailyTotals),
                backgroundColor: '#d97706',
                borderRadius: 6
            }]
        },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });

    new Chart(document.getElementById('monthlySalesChart'), {
        type: 'line',
        data: {
            labels: @json($monthlyLabels),
            datasets: [{
                label: 'Monthly Sales ({{ $currency }})',
                data: @json($monthlyTotals),
                borderColor: '#141418',
                backgroundColor: 'rgba(217, 119, 6, 0.15)',
                fill: true,
                tension: 0.35
            }]
        },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
</script>
@endpush
