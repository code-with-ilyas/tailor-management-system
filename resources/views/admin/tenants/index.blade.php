@extends('layouts.master')

@section('title', 'Multi-Tenant Clients - Master Admin')
@section('page_title', 'Client Tenants & System Assignment')
@section('page_subtitle', 'Create client accounts, assign single/multiple shops, manage subscriptions & backups')

@section('content')
<div class="space-y-6">

    <!-- Top Action Bar -->
    <div class="bg-[#141418] text-white rounded-2xl p-5 border border-amber-500/20 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-widest text-amber-400">Master Admin Control</span>
            <h2 class="text-xl font-bold mt-0.5">Multi-Tenant SaaS Clients</h2>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.backup') }}" class="px-4 py-2 rounded-xl bg-white/10 text-amber-300 text-xs font-semibold hover:bg-white/15 transition">
                <i class="fas fa-download mr-1.5"></i> JSON System Backup
            </a>
            <a href="{{ route('admin.settings.index') }}" class="px-4 py-2 rounded-xl bg-amber-500 text-[#141418] text-xs font-bold hover:bg-amber-400 transition">
                <i class="fas fa-palette mr-1.5"></i> Per-Client Branding CMS
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
            </ul>
        </div>
    @endif

    <!-- Create New Client Tenant Form -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
        <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
            <i class="fas fa-plus-circle text-amber-600"></i> Create New Client Tenant + Initial Shop + Owner Account
        </h3>

        <form action="{{ route('admin.tenants.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Company / Brand Name *</label>
                    <input type="text" name="name" required placeholder="e.g. Al-Noor Bespoke" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Owner Name *</label>
                    <input type="text" name="owner_name" required placeholder="e.g. Tariq Mahmood" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Owner Login Email *</label>
                    <input type="email" name="email" required placeholder="owner@client.com" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Phone</label>
                    <input type="text" name="phone" placeholder="+92 300 0000000" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Owner Password *</label>
                    <input type="password" name="password" required placeholder="Min 6 chars" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Owner Profile Photo</label>
                    <input type="file" name="profile_photo" accept="image/*" class="w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-[#141418] file:text-amber-400">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Initial Shop / Branch Name *</label>
                    <input type="text" name="initial_branch_name" required placeholder="Main Branch" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Initial Shop City</label>
                    <input type="text" name="initial_branch_city" value="Lahore" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Shop Mode *</label>
                        <select name="shop_mode" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm">
                            <option value="single">Single Shop</option>
                            <option value="multiple">Multiple Shops</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Branch Limit</label>
                        <input type="number" name="branch_limit" min="1" placeholder="Unlimited" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Subscription *</label>
                    <select name="subscription_type" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                        <option value="lifetime">Lifetime</option>
                        <option value="expiring">Expiring (7-Day Grace)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Subscription End Date</label>
                    <input type="date" name="subscription_ends_at" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                </div>
            </div>

            <!-- Per-Client Features -->
            <div class="p-4 bg-[#f8f8fa] rounded-xl border border-gray-200/70">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-600 mb-2">Enabled Modules for This Client</p>
                <div class="flex flex-wrap gap-4 text-xs">
                    @foreach(['orders' => 'Orders', 'tracking' => 'Main Tracking (A-F)', 'measurements' => 'Measurements', 'designs' => 'Designs', 'payments' => 'Payments', 'reports' => 'Reports', 'ecommerce' => 'Online Store'] as $fKey => $fLabel)
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="features[{{ $fKey }}]" value="1" checked class="rounded border-gray-300 text-amber-600">
                            <span>{{ $fLabel }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-6 py-2.5 bg-[#141418] text-amber-400 font-bold rounded-xl text-sm hover:bg-gray-900 transition">
                    <i class="fas fa-user-plus mr-1.5"></i> Create Client Tenant
                </button>
            </div>
        </form>
    </div>

    <!-- Tenants Table -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Client &amp; Branded URL</th>
                    <th class="px-5 py-3.5">Owner &amp; Contact</th>
                    <th class="px-5 py-3.5">Mode &amp; Limit</th>
                    <th class="px-5 py-3.5">Subscription</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Controls</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($tenants as $tenant)
                <tr>
                    <td class="px-5 py-4">
                        <div class="font-bold text-gray-900">{{ $tenant->name }}</div>
                        <a href="{{ url('/?client=' . $tenant->slug) }}" target="_blank" class="text-xs text-amber-600 hover:underline">
                            /?client={{ $tenant->slug }} <i class="fas fa-external-link-alt ml-1 text-[10px]"></i>
                        </a>
                    </td>
                    <td class="px-5 py-4">
                        <div class="font-medium text-gray-800">{{ $tenant->owner_name }}</div>
                        <div class="text-xs text-gray-500">{{ $tenant->email }}</div>
                    </td>
                    <td class="px-5 py-4">
                        <form action="{{ route('admin.tenants.limit', $tenant) }}" method="POST" class="flex items-center gap-1.5">
                            @csrf
                            <select name="shop_mode" class="px-2 py-1 border border-gray-200 rounded-lg text-xs">
                                <option value="single" {{ $tenant->shop_mode === 'single' ? 'selected' : '' }}>Single</option>
                                <option value="multiple" {{ $tenant->shop_mode === 'multiple' ? 'selected' : '' }}>Multiple</option>
                            </select>
                            <input type="number" name="branch_limit" value="{{ $tenant->branch_limit }}" placeholder="∞" class="w-14 px-2 py-1 border border-gray-200 rounded-lg text-xs">
                            <button type="submit" class="px-2.5 py-1 bg-gray-800 text-amber-400 rounded-lg text-xs">Save</button>
                        </form>
                        <p class="text-[11px] text-gray-400 mt-1">{{ $tenant->branches_count }} / {{ $tenant->branch_limit ?? 'Unlimited' }} branches</p>
                    </td>
                    <td class="px-5 py-4 text-xs">
                        @if($tenant->subscription_type === 'lifetime')
                            <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 font-semibold">Lifetime</span>
                        @else
                            <div class="font-semibold text-gray-800">Ends: {{ $tenant->subscription_ends_at?->format('d M Y') }}</div>
                            <form action="{{ route('admin.tenants.renew', $tenant) }}" method="POST" class="mt-1 flex gap-1">
                                @csrf
                                <button name="days" value="30" class="px-2 py-0.5 bg-blue-50 text-blue-700 rounded hover:bg-blue-100">+30d</button>
                                <button name="type" value="lifetime" class="px-2 py-0.5 bg-amber-50 text-amber-700 rounded hover:bg-amber-100">Lifetime</button>
                            </form>
                        @endif
                    </td>
                    <td class="px-5 py-4">
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $tenant->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                            {{ ucfirst($tenant->status) }}
                        </span>
                    </td>
                    <td class="px-5 py-4 text-right space-x-2">
                        <a href="{{ route('admin.settings.index', ['tenant_id' => $tenant->id]) }}" class="px-2.5 py-1.5 rounded-lg bg-amber-50 text-amber-800 text-xs font-semibold hover:bg-amber-100">Branding</a>
                        <form action="{{ route('admin.tenants.toggle', $tenant) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold {{ $tenant->status === 'active' ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                {{ $tenant->status === 'active' ? 'Suspend' : 'Activate' }}
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-5 py-8 text-center text-gray-500">No client tenants created yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $tenants->links() }}</div>
</div>
@endsection
