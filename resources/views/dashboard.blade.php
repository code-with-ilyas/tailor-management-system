@extends('layouts.master')

@section('title', 'Dashboard - ' . ($activeBranch->name ?? 'Tailor POS'))
@section('page_title', 'Executive Dashboard')
@section('page_subtitle', 'Real-time overview for ' . ($activeBranch->name ?? 'All Shops'))

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        <a href="{{ route('orders.index', ['from_date' => now()->toDateString(), 'to_date' => now()->toDateString()]) }}" class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm stat-card border-l-4 border-l-amber-500 block">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Today's Orders</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $totalTodayOrders }}</p>
                    <p class="text-[11px] text-amber-600 font-medium mt-0.5">{{ \App\Support\Money::format($todayIncome) }} received today</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0"><i class="fas fa-calendar-day"></i></div>
            </div>
        </a>

        <a href="{{ route('orders.index', ['status' => 'ready']) }}" class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm stat-card border-l-4 border-l-emerald-500 block">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Ready for Delivery</p>
                    <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $readyOrders }}</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">Waiting for pickup / delivery</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0"><i class="fas fa-check-circle"></i></div>
            </div>
        </a>

        <a href="{{ route('reports.outstanding') }}" class="bg-[#141418] text-white rounded-2xl p-4 border border-amber-500/30 shadow-sm stat-card block">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-300">Total Baqaya</p>
                    <p class="text-2xl font-bold text-white mt-1">{{ \App\Support\Money::format($totalBaqaya) }}</p>
                    <p class="text-[11px] text-gray-300 mt-0.5">{{ $ledgerTotals['customers_with_balance'] ?? 0 }} customer(s) with balance</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-500/15 text-amber-400 flex items-center justify-center shrink-0"><i class="fas fa-hand-holding-usd"></i></div>
            </div>
        </a>

        <a href="{{ route('inventory.index', ['low_stock' => 1]) }}" class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm stat-card border-l-4 border-l-red-500 block">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">Low Stock</p>
                    <p class="text-2xl font-bold text-red-600 mt-1">{{ $lowStockCount }}</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">Item(s) need attention</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-red-50 text-red-600 flex items-center justify-center shrink-0"><i class="fas fa-box-open"></i></div>
            </div>
        </a>

        <a href="{{ route('reports.sales') }}" class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm stat-card border-l-4 border-l-blue-500 block">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">This Month Sales</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ \App\Support\Money::format($thisMonthSales) }}</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">{{ $thisMonthOrders }} order(s) this month</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0"><i class="fas fa-chart-line"></i></div>
            </div>
        </a>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <a href="{{ route('orders.index', ['status' => 'cutting']) }}" class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm stat-card block">
            <p class="text-xs font-medium text-gray-500">Cutting</p>
            <p class="text-2xl font-bold text-purple-600 mt-1">{{ $cuttingOrders }}</p>
        </a>
        <a href="{{ route('orders.index', ['status' => 'stitching']) }}" class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm stat-card block">
            <p class="text-xs font-medium text-gray-500">Tailor Work</p>
            <p class="text-2xl font-bold text-indigo-600 mt-1">{{ $tailorWorkOrders }}</p>
        </a>
        <a href="{{ route('orders.index', ['late' => 1]) }}" class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm stat-card block">
            <p class="text-xs font-medium text-gray-500">Overdue Deliveries</p>
            <p class="text-2xl font-bold text-red-600 mt-1">{{ $overdueDeliveriesCount }}</p>
        </a>
        <a href="{{ route('payments.index') }}" class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm stat-card block">
            <p class="text-xs font-medium text-gray-500">Total Income Collected</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ \App\Support\Money::format($totalIncome) }}</p>
        </a>
        <a href="{{ route('expenses.index') }}" class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm stat-card block">
            <p class="text-xs font-medium text-gray-500">Total Expenses</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">{{ \App\Support\Money::format($totalExpenses) }}</p>
        </a>
    </div>

    @if(($lowStockCount ?? 0) > 0)
        <a href="{{ route('inventory.index', ['low_stock' => 1]) }}" class="block bg-red-50 border border-red-200 rounded-2xl p-4">
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <i class="fas fa-exclamation-triangle text-red-500 text-xl"></i>
                    <div>
                        <div class="font-bold text-red-700">{{ $lowStockCount }} item(s) low on stock</div>
                        <div class="text-xs text-red-500">{{ $lowStockItems->map(fn($i) => $i->name . ' (' . $i->quantity . ' ' . $i->unit . ')')->implode(', ') }}</div>
                    </div>
                </div>
                <span class="text-xs font-semibold text-red-600 shrink-0">View Inventory <i class="fas fa-arrow-right ml-1"></i></span>
            </div>
        </a>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 xl:col-span-1">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <h3 class="font-bold text-gray-900">Sales</h3>
                    <p class="text-xs text-gray-500">Order value in Rs</p>
                </div>
                <div class="inline-flex rounded-xl bg-gray-100 p-1 text-xs font-bold">
                    <button type="button" data-sales-range="7" class="sales-range-btn px-3 py-1.5 rounded-lg bg-[#141418] text-amber-400">7 Days</button>
                    <button type="button" data-sales-range="30" class="sales-range-btn px-3 py-1.5 rounded-lg text-gray-600">30 Days</button>
                </div>
            </div>
            <div class="relative h-64"><canvas id="salesChart"></canvas></div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-bold text-gray-900">Orders by Status</h3>
                    <p class="text-xs text-gray-500">{{ $totalOrders }} total order(s)</p>
                </div>
                <span class="text-xs text-amber-600 font-semibold">Live</span>
            </div>
            <div class="relative h-64"><canvas id="statusChart"></canvas></div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-bold text-gray-900">Baqaya Aging</h3>
                    <p class="text-xs text-gray-500">FIFO ledger aging</p>
                </div>
                <a href="{{ route('reports.outstanding') }}" class="text-xs text-amber-600 font-semibold hover:underline">Full Report</a>
            </div>
            <div class="relative h-64"><canvas id="agingChart"></canvas></div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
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
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#141418] text-amber-400">{{ $staff->active_suits }} Active Suits</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-500 py-6 text-center">No active tailors or cutting masters assigned yet.</p>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-bell text-red-500"></i> Overdue Deliveries
                </h3>
                <a href="{{ route('orders.index', ['late' => 1]) }}" class="text-xs text-amber-600 font-semibold hover:underline">View All</a>
            </div>
            @if($overdueDeliveries->isNotEmpty())
                <div class="space-y-3">
                    @foreach($overdueDeliveries as $late)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 rounded-xl bg-red-50/70 border border-red-100">
                            <div class="min-w-0">
                                <a href="{{ route('orders.show', $late) }}" class="font-semibold text-sm text-gray-900 hover:text-amber-700">{{ $late->order_number }} — {{ $late->customer->name ?? $late->guest_name ?? 'Customer' }}</a>
                                <p class="text-xs text-red-600">Due: {{ $late->delivery_date?->format('d M Y') }} ({{ $late->days_overdue }} day(s) overdue) · Remaining {{ \App\Support\Money::format($late->remaining_amount) }}</p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-red-600 text-white uppercase">{{ str_replace('_', ' ', $late->status) }}</span>
                                @if($late->whatsapp_url)
                                    <a href="{{ $late->whatsapp_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-500 text-white text-xs font-bold hover:bg-emerald-600 transition">
                                        <i class="fab fa-whatsapp"></i> WhatsApp
                                    </a>
                                @else
                                    <span class="px-3 py-1.5 rounded-lg bg-gray-200 text-gray-500 text-xs font-bold" title="No valid WhatsApp number">No WhatsApp</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-emerald-600 py-6 text-center"><i class="fas fa-check-circle mr-1"></i> No overdue deliveries right now.</p>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-gray-900">Recent Orders</h3>
                <a href="{{ route('orders.index') }}" class="text-xs text-amber-600 font-semibold hover:underline">All Orders</a>
            </div>
            <div class="divide-y divide-gray-100">
                @forelse($recentOrders as $order)
                    <div class="py-3 flex items-center justify-between text-sm gap-3">
                        <div>
                            <a href="{{ route('orders.show', $order) }}" class="font-semibold text-gray-900 hover:text-amber-600">{{ $order->order_number }}</a>
                            <p class="text-xs text-gray-500">{{ $order->customer->name ?? $order->guest_name ?? 'N/A' }} • {{ $order->order_date?->format('d M Y') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-gray-900">{{ \App\Support\Money::format($order->total_amount) }}</p>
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
                    <div class="py-3 flex items-center justify-between text-sm gap-3">
                        <div>
                            <p class="font-semibold text-gray-900">{{ $payment->customer->name ?? 'Customer' }}</p>
                            <p class="text-xs text-gray-500">{{ $payment->order->order_number ?? '-' }} • {{ ucfirst($payment->payment_method) }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-emerald-600">+ {{ \App\Support\Money::format($payment->amount) }}</p>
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
    // Vite bundles are deferred modules, so wait for DOMContentLoaded
    // (which fires after deferred scripts) before using window.Chart.
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Chart === 'undefined') return;

        const formatRs = (value) => 'Rs ' + Number(value || 0).toLocaleString('en-PK', { maximumFractionDigits: 0 });
        const salesData = {
            7: { labels: @json($sales7Labels), data: @json($sales7Totals) },
            30: { labels: @json($sales30Labels), data: @json($sales30Totals) }
        };

        const salesChart = new Chart(document.getElementById('salesChart'), {
            type: 'bar',
            data: {
                labels: salesData[7].labels,
                datasets: [{
                    label: 'Sales',
                    data: salesData[7].data,
                    backgroundColor: '#d97706',
                    hoverBackgroundColor: '#b45309',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (ctx) => formatRs(ctx.parsed.y) } }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { callback: (value) => formatRs(value) } },
                    x: { ticks: { maxTicksLimit: 10 } }
                }
            }
        });

        document.querySelectorAll('.sales-range-btn').forEach(function(button) {
            button.addEventListener('click', function() {
                const range = button.dataset.salesRange;
                salesChart.data.labels = salesData[range].labels;
                salesChart.data.datasets[0].data = salesData[range].data;
                salesChart.update();
                document.querySelectorAll('.sales-range-btn').forEach(function(btn) {
                    const active = btn === button;
                    btn.classList.toggle('bg-[#141418]', active);
                    btn.classList.toggle('text-amber-400', active);
                    btn.classList.toggle('text-gray-600', !active);
                });
            });
        });

        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: @json($statusLabels),
                datasets: [{
                    data: @json($statusTotals),
                    backgroundColor: ['#f59e0b', '#3b82f6', '#8b5cf6', '#6366f1', '#ec4899', '#10b981', '#6b7280', '#ef4444'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } }
            }
        });

        new Chart(document.getElementById('agingChart'), {
            type: 'bar',
            data: {
                labels: @json($baqayaAgingLabels),
                datasets: [{
                    label: 'Baqaya',
                    data: @json($baqayaAgingTotals),
                    backgroundColor: ['#10b981', '#f59e0b', '#f97316', '#ef4444'],
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (ctx) => formatRs(ctx.parsed.x) } }
                },
                scales: { x: { beginAtZero: true, ticks: { callback: (value) => formatRs(value) } } }
            }
        });
    });
</script>
@endpush
