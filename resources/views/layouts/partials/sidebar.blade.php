@php
    $user = auth()->user();
    $siteData = $site ?? \App\Services\TenantContext::allFor();
    $brandLabel = trim(($siteData['brand_name'] ?? 'Bespoke') . ' ' . ($siteData['brand_accent'] ?? 'Tailor'));
@endphp
<aside id="admin-sidebar" class="fixed lg:sticky lg:top-0 lg:h-screen inset-y-0 left-0 z-40 w-68 lg:w-64 -translate-x-full lg:translate-x-0 bg-[#141418] text-white flex flex-col border-r border-amber-500/20 shadow-2xl transition-all duration-200 shrink-0 no-print">

    <!-- Sidebar Header -->
    <div class="p-5 border-b border-white/10 shrink-0">
        <a href="{{ $user && $user->isMasterAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="flex items-center gap-3 hover:opacity-90 transition-opacity min-w-0">
            @if(!empty($siteData['brand_logo']))
                <img src="{{ asset('uploads/branding/' . $siteData['brand_logo']) }}" alt="Logo" class="w-10 h-10 rounded-xl object-cover border border-amber-500/40 shrink-0">
            @else
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-400 to-amber-600 flex items-center justify-center text-[#141418] shadow-md shrink-0">
                    <i class="fas fa-cut text-lg"></i>
                </div>
            @endif
            <div class="sidebar-text min-w-0 flex-1">
                <h1 class="text-sm font-bold text-white truncate" title="{{ $brandLabel }}">
                    {{ $brandLabel }}
                </h1>
                <p class="text-[11px] text-amber-400 truncate">{{ $user && $user->isMasterAdmin() ? 'Master Admin' : ($activeBranch->city ?? 'Atelier System') }}</p>
            </div>
        </a>
    </div>

    <!-- Sidebar Navigation -->
    <nav class="flex-1 px-3 py-4 space-y-5 overflow-y-auto">

        @if($user && $user->isMasterAdmin())
            <!-- Clean Master Admin Sidebar (4 Focused Links) -->
            <div class="space-y-1.5">
                <p class="sidebar-group-title text-[10px] font-semibold text-gray-400 uppercase tracking-wider px-3 mb-2">Master Control</p>

                <a href="{{ route('home') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-xl text-gray-300 hover:bg-white/5 hover:text-amber-300 transition">
                    <i class="fas fa-home w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Home Page</span>
                </a>

                <a href="{{ route('admin.dashboard') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.dashboard') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-crown w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Master Admin</span>
                </a>

                <a href="{{ route('admin.tenants.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.tenants*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-building w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Clients &amp; Subscriptions</span>
                </a>

                <a href="{{ route('admin.settings.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.settings*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-palette w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Home Page Settings</span>
                </a>
                <a href="{{ route('admin.plans.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('admin.plans.*') ? 'bg-amber-500/15 text-amber-400' : 'text-gray-300 hover:bg-white/5' }}">
                    <i class="fas fa-layer-group w-5 text-center"></i><span class="sidebar-text">SaaS Plans</span>
                </a>
                <a href="{{ route('branches.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('branches.*') ? 'bg-amber-500/15 text-amber-400' : 'text-gray-300 hover:bg-white/5' }}">
                    <i class="fas fa-code-branch w-5 text-center"></i><span class="sidebar-text">All Branches</span>
                </a>
            </div>
        @else
            <!-- Shop Staff & Tailor Navigation -->
            <div class="space-y-1">
                <p class="sidebar-group-title text-[10px] font-semibold text-gray-400 uppercase tracking-wider px-3 mb-2">Main Menu</p>
                <a href="{{ route('home') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl text-gray-300 hover:bg-white/5 hover:text-amber-300 transition">
                    <i class="fas fa-home w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Home Page</span>
                </a>
                <a href="{{ route('dashboard') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('dashboard') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-chart-line w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Dashboard</span>
                </a>
            </div>

            <div class="space-y-1">
                <p class="sidebar-group-title text-[10px] font-semibold text-gray-400 uppercase tracking-wider px-3 mb-2">Tailoring</p>
                @if($user && $user->canAccessModule('customers'))
                <a href="{{ route('customers.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('customers*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-users w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Customers</span>
                </a>
                @endif
                @if($user && $user->hasRole(['admin', 'manager']))
                <a href="{{ route('subscribers.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('subscribers*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-envelope-open-text w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Subscribers</span>
                </a>
                @endif
                @if($user && $user->canAccessModule('designs'))
                <a href="{{ route('designs.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('designs*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-tshirt w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Designs</span>
                </a>
                @endif
                @if($user && $user->canAccessModule('measurements'))
                <a href="{{ route('measurements.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('measurements*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-ruler-combined w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Measurements</span>
                </a>
                @endif
            </div>

            <div class="space-y-1">
                <p class="sidebar-group-title text-[10px] font-semibold text-gray-400 uppercase tracking-wider px-3 mb-2">Orders &amp; Finance</p>
                @if($user && $user->canAccessModule('tracking'))
                <a href="{{ route('tracking.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('tracking*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-stream w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Main Tracking (A–F)</span>
                </a>
                @endif
                @if($user && $user->canAccessModule('bookings') && ($activeTenant?->hasFeature('bookings') ?? true))
                <a href="{{ route('bookings.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('bookings*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-calendar-check w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Online Bookings</span>
                </a>
                <a href="{{ route('notifications.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('notifications*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-bell w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Notification Logs</span>
                </a>
                @endif
                @if($user && $user->canAccessModule('orders'))
                <a href="{{ route('orders.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('orders*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-shopping-bag w-5 text-center"></i>
                    <span class="sidebar-text text-sm">All Orders</span>
                </a>
                @endif
                @if($user && $user->canAccessModule('payments'))
                <a href="{{ route('payments.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('payments*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-credit-card w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Payments</span>
                </a>
                @endif
                @if($user && $user->canAccessModule('expenses') && ($activeTenant?->hasFeature('expenses') ?? true))
                <a href="{{ route('expenses.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('expenses*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-wallet w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Expenses</span>
                </a>
                <a href="{{ route('cash-closing.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('cash-closing*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-cash-register w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Cash Closing</span>
                </a>
                @endif
                @if($user && $user->canAccessModule('inventory') && ($activeTenant?->hasFeature('inventory') ?? true))
                <a href="{{ route('inventory.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('inventory*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-boxes w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Inventory</span>
                </a>
                <a href="{{ route('suppliers.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('suppliers*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-truck-loading w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Suppliers</span>
                </a>
                @endif
                @if($user && $user->canAccessModule('staff') && ($activeTenant?->hasFeature('staff') ?? true))
                <a href="{{ route('staff.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('staff.index') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-user-clock w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Staff Attendance</span>
                </a>
                <a href="{{ route('staff.payouts') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('staff.payouts') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-money-check-alt w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Staff Payouts</span>
                </a>
                @endif
                @if($user && $user->canAccessModule('reports'))
                <a href="{{ route('reports.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('reports*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-chart-pie w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Reports</span>
                </a>
                @if(auth()->user()?->isAdmin() || auth()->user()?->isMasterAdmin())
                <a href="{{ route('activity.index') }}" class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('activity.*') ? 'bg-amber-500/15 text-amber-400' : 'text-gray-300 hover:bg-white/5' }}">
                    <i class="fas fa-history w-5 text-center"></i><span class="sidebar-text">Activity Log</span>
                </a>
                @endif
                @endif
            </div>

            @if($user && $user->hasRole(['admin']))
            <div class="space-y-1">
                <p class="sidebar-group-title text-[10px] font-semibold text-gray-400 uppercase tracking-wider px-3 mb-2">Shop Staff</p>
                <a href="{{ route('users.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('users*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-user-shield w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Staff &amp; Users</span>
                </a>
                <a href="{{ route('subscription.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('subscription*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-crown w-5 text-center"></i>
                    <span class="sidebar-text text-sm">My Subscription</span>
                </a>
                <a href="{{ route('settings.shop.edit') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('settings.shop*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-store w-5 text-center"></i>
                    <span class="sidebar-text text-sm">Shop Settings</span>
                </a>
                <a href="{{ route('branches.index') }}"
                    class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('branches*') ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-semibold shadow-md' : 'text-gray-300 hover:bg-white/5 hover:text-amber-300' }}">
                    <i class="fas fa-code-branch w-5 text-center"></i>
                    <span class="sidebar-text text-sm">My Branches</span>
                </a>
            </div>
            @endif
        @endif
    </nav>

    <!-- Dynamic Sidebar Bottom Card -->
    <div class="sidebar-text mx-3 mb-3 p-3.5 rounded-2xl bg-[#1d1d24] border border-amber-500/20 flex items-center gap-3">
        @if(!empty($siteData['sidebar_card_image']))
            <img src="{{ asset('uploads/branding/' . $siteData['sidebar_card_image']) }}" class="w-9 h-9 rounded-lg object-cover shrink-0">
        @else
            <div class="w-9 h-9 rounded-lg bg-amber-500/15 text-amber-400 flex items-center justify-center shrink-0">
                <i class="fas fa-crown text-sm"></i>
            </div>
        @endif
        <div class="min-w-0">
            <p class="text-xs font-bold text-white truncate">{{ $siteData['sidebar_card_title'] ?? 'Bespoke Atelier' }}</p>
            <p class="text-[10px] text-amber-400 font-semibold truncate">{{ $siteData['sidebar_card_highlight'] ?? 'PKR Ready' }}</p>
            <p class="text-[10px] text-gray-400 truncate">{{ $siteData['sidebar_card_subtitle'] ?? 'Multi-Shop Control' }}</p>
        </div>
    </div>

    <!-- Bottom Logout -->
    <div class="p-3 border-t border-white/10 shrink-0">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="sidebar-link w-full flex items-center gap-3 px-3 py-2 rounded-xl text-red-400 hover:bg-red-500/10 transition">
                <i class="fas fa-sign-out-alt w-5 text-center"></i>
                <span class="sidebar-text text-sm font-medium">Sign Out</span>
            </button>
        </form>
    </div>
</aside>
