@extends('layouts.master')

@section('title', 'Master Admin Dashboard - ' . ($activeBranch->name ?? 'Bespoke Tailor'))
@section('page_title', 'Master Admin Dashboard')
@section('page_subtitle', 'Multi-tenant SaaS overview, client subscriptions & system backup')

@section('content')
<div class="space-y-6">

    <!-- Top Action Header -->
    <div class="bg-[#141418] text-white rounded-2xl p-6 border border-amber-500/20 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-widest text-amber-400">SaaS Control Center</span>
            <h2 class="text-2xl font-bold mt-1">Welcome, {{ auth()->user()->name }}</h2>
            <p class="text-xs text-gray-400 mt-1">Manage all client accounts, shop limits, subscriptions, and per-client Home Page branding.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.backup') }}" class="px-4 py-2.5 rounded-xl bg-white/10 text-amber-300 text-xs font-semibold hover:bg-white/20 transition">
                <i class="fas fa-download mr-1.5"></i> Download Backup
            </a>
            <a href="{{ route('admin.tenants.index') }}" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] text-xs font-bold hover:from-amber-400 hover:to-amber-500 transition shadow">
                <i class="fas fa-plus mr-1.5"></i> + Add / Manage Clients
            </a>
        </div>
    </div>

    <!-- SaaS KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <a href="{{ route('admin.tenants.index') }}" class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm stat-card border-l-4 border-l-amber-500 block">
            <p class="text-xs font-semibold uppercase text-gray-500">Total Clients</p>
            <p class="text-3xl font-bold text-gray-900 mt-1">{{ $totalTenants }}</p>
        </a>
        <a href="{{ route('admin.tenants.index') }}" class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm stat-card border-l-4 border-l-emerald-500 block">
            <p class="text-xs font-semibold uppercase text-gray-500">Active Clients</p>
            <p class="text-3xl font-bold text-emerald-600 mt-1">{{ $activeTenants }}</p>
        </a>
        <a href="{{ route('admin.tenants.index') }}" class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm stat-card border-l-4 border-l-red-500 block">
            <p class="text-xs font-semibold uppercase text-gray-500">Suspended</p>
            <p class="text-3xl font-bold text-red-600 mt-1">{{ $suspendedTenants }}</p>
        </a>
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm border-l-4 border-l-blue-500">
            <p class="text-xs font-semibold uppercase text-gray-500">Total Shops</p>
            <p class="text-3xl font-bold text-blue-600 mt-1">{{ $totalBranches }}</p>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm border-l-4 border-l-purple-500">
            <p class="text-xs font-semibold uppercase text-gray-500">System Orders</p>
            <p class="text-3xl font-bold text-purple-600 mt-1">{{ $totalOrders }}</p>
        </div>
    </div>

    <!-- Expiring / Grace Period Alerts -->
    @if($expiringAlerts->isNotEmpty())
    <div class="bg-white rounded-2xl border border-red-200 shadow-sm p-5">
        <h3 class="font-bold text-red-700 mb-3 flex items-center gap-2 text-sm">
            <i class="fas fa-exclamation-triangle"></i> Expiring / Grace Period Alerts
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach($expiringAlerts as $alertTenant)
                <div class="p-3.5 rounded-xl bg-red-50 border border-red-100 flex items-center justify-between">
                    <div>
                        <p class="font-bold text-sm text-gray-900">{{ $alertTenant->name }}</p>
                        <p class="text-xs text-red-600">
                            Ends: {{ $alertTenant->subscription_ends_at?->format('d M Y') }}
                            @if($alertTenant->isInGracePeriod()) (In 7-day Grace Period) @endif
                        </p>
                    </div>
                    <a href="{{ route('admin.tenants.index') }}" class="px-3 py-1 rounded-lg bg-red-600 text-white text-xs font-semibold">Manage</a>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    <!-- Recent Clients Table -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm table-wrap">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-bold text-gray-900">Recent Client Accounts</h3>
            <a href="{{ route('admin.tenants.index') }}" class="text-xs font-semibold text-amber-600 hover:underline">View All Clients</a>
        </div>
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3">Client / Brand</th>
                    <th class="px-5 py-3 col-med">Owner</th>
                    <th class="px-5 py-3 col-low">Mode</th>
                    <th class="px-5 py-3 col-med">Branches</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Branded Home</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($recentTenants as $t)
                <tr>
                    <td class="px-5 py-3.5 font-bold text-gray-900">{{ $t->name }}</td>
                    <td class="px-5 py-3.5 text-gray-600 col-med">{{ $t->owner_name }} ({{ $t->email }})</td>
                    <td class="px-5 py-3.5 capitalize col-low">{{ $t->shop_mode }}</td>
                    <td class="px-5 py-3.5 col-med">{{ $t->branches_count }} / {{ $t->branch_limit ?? '∞' }}</td>
                    <td class="px-5 py-3.5">
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $t->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                            {{ ucfirst($t->status) }}
                        </span>
                    </td>
                    <td class="px-5 py-3.5 text-right">
                        <a href="{{ url('/?client=' . $t->slug) }}" target="_blank" class="text-xs font-semibold text-amber-600 hover:underline">
                            /?client={{ $t->slug }}
                        </a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-5 py-8 text-center text-gray-500">No clients added yet. Click "+ Add / Manage Clients" above.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>
@endsection
