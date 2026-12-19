<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', ($activeBranch->name ?? 'Tailor POS') . ' - Management System')</title>

    <!-- Tailwind CSS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Font Awesome -->

    <!-- Google Fonts -->

    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; }

        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f1f1f4; border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: #c5c5cf; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #d97706; }

        .sidebar-link { transition: all 0.2s ease; }
        .stat-card { transition: all 0.25s ease; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 12px 24px -8px rgba(20, 20, 24, 0.14); }

        /* Collapsible Sidebar */
        #admin-sidebar.collapsed { width: 5rem; }
        #admin-sidebar.collapsed .sidebar-text,
        #admin-sidebar.collapsed .sidebar-group-title { display: none; }
        #admin-sidebar.collapsed .sidebar-link { justify-content: center; padding-left: 0; padding-right: 0; }

        /* Focused full-width pages (measurement create/edit) */
        body.no-sidebar main { width: 100%; }
        body.no-sidebar #admin-header h1 { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        @media (max-width: 640px) {
            body.no-sidebar #admin-header h1 { font-size: 15px; }
            body.no-sidebar .topbar-back-link { padding: 6px 8px; }
        }

        /* Global Luxury Charcoal + Gold Table Theme */
        main table thead,
        main table thead tr {
            background: #141418 !important;
            background-image: none !important;
        }
        main table thead th {
            color: #fbbf24 !important;
            font-weight: 600;
            letter-spacing: 0.05em;
            border-bottom: 2px solid rgba(245, 158, 11, 0.35) !important;
        }
        main table tbody tr {
            transition: background-color 0.15s ease;
        }
        main table tbody tr:hover {
            background-color: rgba(245, 158, 11, 0.06) !important;
        }

        /* Global Luxury Charcoal + Gold Primary Button & Focus Theme across all views */
        main a.bg-blue-600,
        main button.bg-blue-600 {
            background-color: #141418 !important;
            color: #fbbf24 !important;
            border: 1px solid rgba(245, 158, 11, 0.35);
        }
        main a.bg-blue-600:hover,
        main button.bg-blue-600:hover {
            background-color: #23232a !important;
        }
        main input:focus, main select:focus, main textarea:focus {
            border-color: #d97706 !important;
            outline: none;
        }

        /* Dark Mode Surface Overrides */
        body.dark-theme { background-color: #0f0f13; color: #f3f4f6; }
        body.dark-theme #admin-header { background-color: #18181f; border-color: rgba(245, 158, 11, 0.2); color: #f3f4f6; }
        body.dark-theme #admin-header h1 { color: #ffffff; }
        body.dark-theme main .bg-white { background-color: #18181f !important; color: #f3f4f6; border-color: rgba(255,255,255,0.08) !important; }
        body.dark-theme main .text-gray-800,
        body.dark-theme main .text-gray-900 { color: #f9fafb !important; }
        body.dark-theme main .text-gray-600,
        body.dark-theme main .text-gray-500 { color: #9ca3af !important; }
        body.dark-theme main .bg-gray-50 { background-color: #1f1f28 !important; }
        body.dark-theme main input,
        body.dark-theme main select,
        body.dark-theme main textarea { background-color: #121217; color: #f9fafb; border-color: rgba(255,255,255,0.15); }

        @media print {
            .no-print { display: none !important; }
            body { background: white !important; padding: 0; margin: 0; }
        }

        /* Toast notifications (small, auto-dismiss — no big popups) */
        #toast-stack { position: fixed; right: 16px; bottom: 16px; z-index: 60; display: flex; flex-direction: column; gap: 10px; max-width: min(92vw, 380px); }
        .toast { display: flex; gap: 10px; align-items: flex-start; background: #141418; color: #f9fafb; border: 1px solid rgba(245,158,11,.35); border-left: 4px solid #d97706; border-radius: 10px; padding: 12px 14px; font-size: 13px; line-height: 1.45; box-shadow: 0 14px 30px -10px rgba(0,0,0,.45); animation: toast-in .22s ease-out; }
        .toast-success { border-left-color: #10b981; }
        .toast-error { border-left-color: #ef4444; }
        .toast-warning { border-left-color: #f59e0b; }
        .toast i { margin-top: 2px; }
        .toast-success i { color: #34d399; }
        .toast-error i { color: #f87171; }
        .toast-warning i { color: #fbbf24; }
        .toast .toast-close { margin-left: auto; background: none; border: none; color: #9ca3af; cursor: pointer; font-size: 14px; line-height: 1; padding: 2px; }
        .toast .toast-close:hover { color: #fff; }
        .toast.toast-out { opacity: 0; transform: translateY(6px); transition: all .25s ease; }
        @keyframes toast-in { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }
        @media (max-width: 640px) { #toast-stack { left: 12px; right: 12px; bottom: 12px; max-width: none; } }
    </style>

    @stack('styles')
</head>

<body class="bg-[#f5f5f8] text-gray-900 {{ ($hideSidebar ?? false) ? 'no-sidebar measurement-focus' : '' }}">

    <div class="flex min-h-screen relative">

        @unless($hideSidebar ?? false)
        <!-- Mobile Backdrop -->
        <div id="sidebar-backdrop" class="hidden fixed inset-0 bg-black/60 z-30 lg:hidden"></div>

        <!-- Sidebar -->
        @include('layouts.partials.sidebar')
        @endunless

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0">

            <!-- Top Navigation Bar -->
            <header id="admin-header" class="bg-white border-b border-gray-200/80 shadow-sm sticky top-0 z-20 no-print">
                <div class="px-4 lg:px-6 py-3 flex justify-between items-center gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        @unless($hideSidebar ?? false)
                        <!-- Mobile menu button -->
                        <button id="mobile-menu-btn" type="button" class="lg:hidden p-2 rounded-lg text-gray-600 hover:bg-gray-100">
                            <i class="fas fa-bars text-lg"></i>
                        </button>
                        <!-- Desktop collapse button -->
                        <button id="desktop-collapse-btn" type="button" title="Toggle Sidebar" class="hidden lg:inline-flex p-2 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-amber-600 transition">
                            <i class="fas fa-bars"></i>
                        </button>
                        @endunless

                        @if(!empty($backUrl))
                        <a href="{{ $backUrl }}" class="topbar-back-link inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-[#141418] text-amber-400 text-xs font-semibold hover:bg-gray-800 transition whitespace-nowrap shrink-0">
                            <i class="fas fa-arrow-left"></i>
                            <span class="hidden sm:inline">{{ $backLabel ?? 'Back' }}</span>
                            <span class="sm:hidden">Back</span>
                        </a>
                        @endif

                        <div class="min-w-0">
                            <h1 class="text-lg lg:text-xl font-bold text-gray-900 leading-tight">@yield('page_title', 'Dashboard')</h1>
                            <p class="text-xs text-gray-500 hidden sm:block">@yield('page_subtitle', 'Welcome back, ' . Auth::user()->name)</p>
                        </div>
                    </div>

                    <!-- Right Side Controls -->
                    <div class="flex items-center gap-2 sm:gap-3">
                        <!-- Active Shop Switcher (Admin/Manager) -->
                        @if(($allBranches ?? collect())->count() > 1 && auth()->user()->hasRole(['admin', 'manager']))
                        <div class="relative hidden sm:block">
                            <button id="branch-menu-btn" type="button" class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-[#141418] text-amber-400 text-xs font-semibold hover:bg-gray-800 transition">
                                <i class="fas fa-store"></i>
                                <span>{{ $activeBranch->name ?? 'Select Shop' }}</span>
                                <i class="fas fa-chevron-down text-[10px]"></i>
                            </button>
                            <div id="branch-menu-dropdown" class="hidden absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-xl py-2 z-30 border border-gray-100">
                                <div class="px-3 py-1 text-[10px] uppercase tracking-wider text-gray-400 font-semibold">Switch Active Shop</div>
                                @foreach($allBranches as $bItem)
                                    <a href="{{ route('branch.switch', $bItem) }}" class="flex items-center justify-between px-3 py-2 text-xs hover:bg-amber-50 {{ $activeBranch && $activeBranch->id === $bItem->id ? 'text-amber-600 font-bold' : 'text-gray-700' }}">
                                        <span>{{ $bItem->name }}</span>
                                        <span class="text-gray-400">{{ $bItem->city }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                        @endif

                        <!-- Global Search: name / phone / Tracking ID -> Customer Page -->
                        <div class="hidden md:block w-56 lg:w-72">
                            @include('layouts.partials.global-search')
                        </div>
                        <button id="mobile-search-btn" type="button" title="Search" class="md:hidden p-2 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-amber-600 transition">
                            <i class="fas fa-search"></i>
                        </button>

                        <!-- Light/Dark Mode Toggle -->
                        <button id="theme-toggle-btn" type="button" title="Toggle Dark/Light Mode" class="p-2 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-amber-600 transition">
                            <i class="fas fa-moon"></i>
                        </button>

                        <!-- Home Link in Top-Right Profile Area -->
                        <a href="{{ route('home') }}" title="Go to Home Page" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-500/10 border border-amber-500/30 text-amber-700 hover:bg-amber-500 hover:text-[#141418] text-xs font-semibold transition">
                            <i class="fas fa-home"></i>
                            <span class="hidden sm:inline">Home</span>
                        </a>

                        <!-- User Dropdown with Profile Image -->
                        <div class="relative">
                            <button id="user-menu-btn" type="button" class="flex items-center gap-2 hover:bg-gray-100 rounded-xl px-2 py-1 transition">
                                @if(Auth::user()->profile_image)
                                    <img src="{{ asset('uploads/profiles/' . Auth::user()->profile_image) }}" alt="{{ Auth::user()->name }}" class="w-8 h-8 rounded-full object-cover border-2 border-amber-500/60">
                                @else
                                    <div class="w-8 h-8 rounded-full bg-[#141418] text-amber-400 border border-amber-500/50 flex items-center justify-center font-bold text-xs uppercase">
                                        {{ substr(Auth::user()->name, 0, 2) }}
                                    </div>
                                @endif
                                <span class="hidden md:inline text-xs font-semibold text-gray-700">{{ Auth::user()->name }}</span>
                                <i class="fas fa-chevron-down text-gray-400 text-xs"></i>
                            </button>

                            <div id="user-menu-dropdown" class="hidden absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-xl py-2 z-30 border border-gray-100">
                                <div class="px-4 py-3 border-b border-gray-100 flex items-center gap-3">
                                    @if(Auth::user()->profile_image)
                                        <img src="{{ asset('uploads/profiles/' . Auth::user()->profile_image) }}" alt="{{ Auth::user()->name }}" class="w-10 h-10 rounded-full object-cover border border-amber-500/50 shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-full bg-[#141418] text-amber-400 flex items-center justify-center font-bold text-sm uppercase shrink-0">
                                            {{ substr(Auth::user()->name, 0, 2) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-gray-800 truncate">{{ Auth::user()->name }}</p>
                                        <p class="text-xs text-gray-500 truncate">{{ Auth::user()->email }}</p>
                                        <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-bold uppercase rounded bg-amber-100 text-amber-800">{{ str_replace('_', ' ', Auth::user()->role) }}</span>
                                    </div>
                                </div>
                                <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-amber-50">
                                    <i class="fas fa-user mr-2 text-amber-600"></i> My Profile &amp; Photo
                                </a>
                                <a href="{{ auth()->user()->isMasterAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-amber-50">
                                    <i class="fas fa-chart-line mr-2 text-amber-600"></i> Dashboard
                                </a>
                                <a href="{{ route('home') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-amber-50">
                                    <i class="fas fa-home mr-2 text-amber-600"></i> Public Home Page
                                </a>
                                @if(auth()->user()->isMasterAdmin())
                                <a href="{{ route('admin.settings.index') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-amber-50">
                                    <i class="fas fa-palette mr-2 text-amber-600"></i> Home Page Settings
                                </a>
                                <a href="{{ route('admin.security.index') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-amber-50">
                                    <i class="fas fa-shield-alt mr-2 text-amber-600"></i> Audit Logs &amp; Backups
                                </a>
                                @endif
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                        <i class="fas fa-sign-out-alt mr-2"></i> Sign Out
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Mobile Global Search row -->
                <div id="mobile-search-row" class="hidden md:hidden px-4 pb-3">
                    @include('layouts.partials.global-search')
                </div>
            </header>

            <!-- Main Content -->
            <main class="p-4 lg:p-6 flex-1">
                @php
                    $subscriptionTenant = auth()->user()?->tenant;
                    $subscriptionState = $subscriptionTenant && !auth()->user()->isMasterAdmin() ? $subscriptionTenant->lifecycleState() : null;
                @endphp
                @if($subscriptionState === 'trial')
                    <div class="mb-4 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-2 no-print">
                        <span><i class="fas fa-clock mr-2"></i>Free trial active — {{ $subscriptionTenant->daysRemaining() ?? 0 }} day(s) remaining (ends {{ $subscriptionTenant->trial_ends_at?->format('d M Y') }}).</span>
                        <a href="{{ route('subscription.index') }}" class="font-bold underline">View Plan &amp; Usage</a>
                    </div>
                @elseif($subscriptionState === 'past_due')
                    <div class="mb-4 p-3.5 rounded-xl bg-orange-50 border border-orange-200 text-orange-900 text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-2 no-print">
                        <span><i class="fas fa-exclamation-triangle mr-2"></i>Subscription payment is due. Grace period ends {{ $subscriptionTenant->graceEndsAt()?->format('d M Y') }} — please renew to avoid read-only access.</span>
                        <a href="{{ route('subscription.index') }}" class="font-bold underline">Renew Now</a>
                    </div>
                @elseif(in_array($subscriptionState, ['suspended', 'pending_approval'], true))
                    <div class="mb-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-900 text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-2 no-print">
                        <span><i class="fas fa-lock mr-2"></i>{{ $subscriptionState === 'pending_approval' ? 'Your shop approval is pending.' : 'Your shop is in read-only mode until the subscription is renewed.' }}</span>
                        <a href="{{ route('subscription.locked') }}" class="font-bold underline">View Details</a>
                    </div>
                @endif
                @yield('content')
            </main>

        </div>
    </div>

    {{-- Central toast notifications: every flash message in the admin
         renders here exactly once (small, auto-dismiss). --}}
    <div id="toast-stack" class="no-print" aria-live="polite"></div>
    <script>
        window.showToast = function(type, message) {
            if (!message) return;
            var stack = document.getElementById('toast-stack');
            if (!stack) return;
            var icons = { success: 'fa-check-circle', error: 'fa-exclamation-circle', warning: 'fa-exclamation-triangle', info: 'fa-info-circle' };
            var toast = document.createElement('div');
            toast.className = 'toast toast-' + type;
            toast.innerHTML = '<i class="fas ' + (icons[type] || icons.info) + '"></i><span></span><button type="button" class="toast-close" aria-label="Dismiss">&times;</button>';
            toast.querySelector('span').textContent = message;
            var dismiss = function() {
                toast.classList.add('toast-out');
                window.setTimeout(function() { toast.remove(); }, 260);
            };
            toast.querySelector('.toast-close').addEventListener('click', dismiss);
            stack.appendChild(toast);
            window.setTimeout(dismiss, type === 'error' ? 7000 : 4500);
        };
        @if(session('success')) window.showToast('success', @json(session('success'))); @endif
        @if(session('error')) window.showToast('error', @json(session('error'))); @endif
        @if(session('warning')) window.showToast('warning', @json(session('warning'))); @endif
        @if(session('info')) window.showToast('info', @json(session('info'))); @endif
        @if($errors->any()) window.showToast('error', @json($errors->first())); @endif
    </script>

    <script>
        (function() {
            const sidebar = document.getElementById('admin-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            const mobileBtn = document.getElementById('mobile-menu-btn');
            const collapseBtn = document.getElementById('desktop-collapse-btn');
            const themeBtn = document.getElementById('theme-toggle-btn');

            // Restore collapsed state
            if (localStorage.getItem('sidebar_collapsed') === '1' && window.innerWidth >= 1024) {
                sidebar?.classList.add('collapsed');
            }

            // Restore theme
            if (localStorage.getItem('admin_dark_mode') === '1') {
                document.body.classList.add('dark-theme');
            }

            collapseBtn?.addEventListener('click', function() {
                sidebar?.classList.toggle('collapsed');
                localStorage.setItem('sidebar_collapsed', sidebar?.classList.contains('collapsed') ? '1' : '0');
            });

            mobileBtn?.addEventListener('click', function() {
                sidebar?.classList.toggle('-translate-x-full');
                backdrop?.classList.toggle('hidden');
            });

            backdrop?.addEventListener('click', function() {
                sidebar?.classList.add('-translate-x-full');
                backdrop?.classList.add('hidden');
            });

            themeBtn?.addEventListener('click', function() {
                document.body.classList.toggle('dark-theme');
                localStorage.setItem('admin_dark_mode', document.body.classList.contains('dark-theme') ? '1' : '0');
            });

            // Dropdowns
            const toggleDropdown = (btnId, menuId) => {
                const btn = document.getElementById(btnId);
                const menu = document.getElementById(menuId);
                btn?.addEventListener('click', (e) => {
                    e.stopPropagation();
                    menu?.classList.toggle('hidden');
                });
                document.addEventListener('click', (e) => {
                    if (menu && !menu.classList.contains('hidden') && !btn?.contains(e.target) && !menu.contains(e.target)) {
                        menu.classList.add('hidden');
                    }
                });
            };
            toggleDropdown('user-menu-btn', 'user-menu-dropdown');
            toggleDropdown('branch-menu-btn', 'branch-menu-dropdown');

            // Global Search: name / phone / Tracking ID -> Customer Page.
            (function() {
                const mobileBtn = document.getElementById('mobile-search-btn');
                const mobileRow = document.getElementById('mobile-search-row');
                mobileBtn?.addEventListener('click', function() {
                    mobileRow?.classList.toggle('hidden');
                    mobileRow?.querySelector('.global-search-input')?.focus();
                });

                const icons = { customer: 'fa-user', order: 'fa-shopping-bag', measurement: 'fa-ruler-combined' };
                const escapeHtml = function(text) {
                    const div = document.createElement('div');
                    div.textContent = text ?? '';
                    return div.innerHTML;
                };

                document.querySelectorAll('.global-search').forEach(function(box) {
                    const input = box.querySelector('.global-search-input');
                    const dropdown = box.querySelector('.global-search-dropdown');
                    const body = box.querySelector('.global-search-body');
                    const clearBtn = box.querySelector('.global-search-clear');
                    const allLink = box.querySelector('.global-search-all');
                    const form = box.querySelector('form');
                    if (!input || !dropdown || !body) return;

                    let timer = null;
                    let seq = 0;
                    let items = [];
                    let activeIndex = -1;

                    const close = function() {
                        dropdown.classList.add('hidden');
                        activeIndex = -1;
                    };
                    const open = function() { dropdown.classList.remove('hidden'); };

                    const setActive = function(index) {
                        activeIndex = index;
                        items.forEach(function(item, i) {
                            item.classList.toggle('bg-amber-50', i === index);
                            item.classList.toggle('ring-1', i === index);
                            item.classList.toggle('ring-amber-300', i === index);
                        });
                        if (index >= 0 && items[index]) items[index].scrollIntoView({ block: 'nearest' });
                    };

                    const render = function(data, q) {
                        items = [];
                        activeIndex = -1;
                        if (allLink) allLink.href = box.dataset.resultsUrl + '?q=' + encodeURIComponent(q);

                        if (!data.total) {
                            body.innerHTML = '<div class="px-5 py-6 text-center">'
                                + '<i class="fas fa-user-slash text-2xl text-gray-300"></i>'
                                + '<p class="text-sm font-bold text-gray-700 mt-2">No results for "' + escapeHtml(q) + '"</p>'
                                + '<p class="text-xs text-gray-500 mt-1">Naam, number ke digits ya Tracking ID check karen.</p>'
                                + '<div class="flex flex-wrap justify-center gap-2 mt-4">'
                                + '<a href="{{ route('customers.create') }}" class="px-3 py-2 rounded-lg bg-[#141418] text-amber-400 text-[11px] font-extrabold">New Customer</a>'
                                + '<a href="{{ route('orders.create') }}" class="px-3 py-2 rounded-lg bg-emerald-600 text-white text-[11px] font-extrabold">New Order</a>'
                                + '</div></div>';
                            open();
                            return;
                        }

                        let html = '';
                        data.groups.forEach(function(group) {
                            if (!group.items.length) return;
                            html += '<div class="px-4 pt-3 pb-1 text-[10px] uppercase tracking-wider text-gray-400 font-extrabold">' + escapeHtml(group.label) + '</div>';
                            group.items.forEach(function(item) {
                                const meta = item.status_badge
                                    ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold ' + escapeHtml(item.status_badge) + '">' + escapeHtml(item.meta) + '</span>'
                                    : (item.meta ? '<span class="text-[11px] font-bold text-gray-500 whitespace-nowrap">' + escapeHtml(item.meta) + '</span>' : '');
                                html += '<a href="' + escapeHtml(item.url) + '" class="global-search-item flex items-center gap-3 px-4 py-2.5 hover:bg-amber-50 transition">'
                                    + '<span class="w-9 h-9 rounded-xl bg-[#141418] text-amber-400 flex items-center justify-center shrink-0"><i class="fas ' + (icons[item.type] || 'fa-search') + ' text-xs"></i></span>'
                                    + '<span class="min-w-0 flex-1"><span class="block text-sm font-extrabold text-gray-900 truncate">' + escapeHtml(item.title) + '</span>'
                                    + '<span class="block text-[11px] text-gray-500 truncate">' + escapeHtml(item.subtitle) + '</span></span>'
                                    + meta + '</a>';
                            });
                        });
                        body.innerHTML = html;
                        items = Array.from(body.querySelectorAll('.global-search-item'));
                        items.forEach(function(item, i) {
                            item.addEventListener('mouseenter', function() { setActive(i); });
                        });
                        setActive(0);
                        open();
                    };

                    const search = function() {
                        const q = input.value.trim();
                        clearBtn?.classList.toggle('hidden', q === '');
                        if (q.length < 2) { close(); return; }
                        const mySeq = ++seq;
                        body.innerHTML = '<div class="px-5 py-5 text-center text-sm text-gray-500"><i class="fas fa-circle-notch fa-spin mr-2 text-amber-600"></i>Searching…</div>';
                        open();
                        fetch(box.dataset.suggestUrl + '?q=' + encodeURIComponent(q), {
                            credentials: 'same-origin',
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                        })
                            .then(function(r) { if (!r.ok) throw new Error('search failed'); return r.json(); })
                            .then(function(data) { if (mySeq === seq) render(data, q); })
                            .catch(function() { if (mySeq === seq) close(); });
                    };

                    input.addEventListener('input', function() {
                        window.clearTimeout(timer);
                        timer = window.setTimeout(search, 250);
                    });
                    input.addEventListener('focus', function() {
                        if (input.value.trim().length >= 2 && body.innerHTML !== '') open();
                    });
                    input.addEventListener('keydown', function(event) {
                        if (event.key === 'ArrowDown') {
                            event.preventDefault();
                            if (items.length) setActive(Math.min(activeIndex + 1, items.length - 1));
                        } else if (event.key === 'ArrowUp') {
                            event.preventDefault();
                            if (items.length) setActive(Math.max(activeIndex - 1, 0));
                        } else if (event.key === 'Escape') {
                            close();
                            input.blur();
                        } else if (event.key === 'Enter') {
                            if (activeIndex >= 0 && items[activeIndex]) {
                                event.preventDefault();
                                window.location.href = items[activeIndex].href;
                            }
                        }
                    });
                    form?.addEventListener('submit', function(event) {
                        if (activeIndex >= 0 && items[activeIndex]) {
                            event.preventDefault();
                            window.location.href = items[activeIndex].href;
                        }
                    });
                    clearBtn?.addEventListener('click', function() {
                        input.value = '';
                        clearBtn.classList.add('hidden');
                        close();
                        input.focus();
                    });
                    document.addEventListener('click', function(event) {
                        if (!box.contains(event.target)) close();
                    });
                });
            })();

            // Shared live search: type-and-filter with AJAX partial swap.
            // Forms opt in with data-live-search + data-live-target="#id".
            document.querySelectorAll('form[data-live-search]').forEach(function(form) {
                const targetSelector = form.getAttribute('data-live-target');
                const target = targetSelector ? document.querySelector(targetSelector) : null;
                if (!target) return;

                let timer = null;
                let requestSeq = 0;

                const bindPagination = function() {
                    target.querySelectorAll('a[href]').forEach(function(link) {
                        const href = link.getAttribute('href') || '';
                        if (!href.includes('page=')) return;
                        link.addEventListener('click', function(event) {
                            event.preventDefault();
                            loadResults(href);
                        });
                    });
                };

                const loadResults = function(url) {
                    const seq = ++requestSeq;
                    const requestUrl = new URL(url, window.location.origin);
                    requestUrl.searchParams.set('ajax', '1');
                    target.style.opacity = '0.55';

                    fetch(requestUrl.toString(), {
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
                    })
                        .then(function(response) {
                            if (!response.ok) throw new Error('Live search failed');
                            return response.text();
                        })
                        .then(function(html) {
                            if (seq !== requestSeq) return;
                            target.innerHTML = html;
                            bindPagination();
                            const cleanUrl = new URL(url, window.location.origin);
                            cleanUrl.searchParams.delete('ajax');
                            window.history.replaceState({}, '', cleanUrl.toString());
                        })
                        .catch(function() {
                            if (seq === requestSeq) form.submit();
                        })
                        .finally(function() {
                            if (seq === requestSeq) target.style.opacity = '';
                        });
                };

                const schedule = function() {
                    window.clearTimeout(timer);
                    timer = window.setTimeout(function() {
                        const params = new URLSearchParams(new FormData(form));
                        params.delete('page');
                        loadResults(form.action + '?' + params.toString());
                    }, 300);
                };

                form.addEventListener('submit', function(event) {
                    event.preventDefault();
                    schedule();
                });
                form.querySelectorAll('input, select, textarea').forEach(function(field) {
                    field.addEventListener('input', schedule);
                    field.addEventListener('change', schedule);
                });
                bindPagination();
            });

            // Report filters apply immediately on change (no Apply button).
            document.querySelectorAll('form[data-auto-submit] select, form[data-auto-submit] input').forEach(function(field) {
                field.addEventListener('change', function() {
                    field.form?.requestSubmit();
                });
            });

            // Double-submit guard: a second click/Enter while a save is in
            // flight must never create a duplicate. Submit buttons disable
            // and show a spinner until the page responds.
            document.querySelectorAll('form').forEach(function(form) {
                var method = (form.getAttribute('method') || 'GET').toUpperCase();
                if (method === 'GET' || form.hasAttribute('data-live-search') || form.hasAttribute('data-auto-submit') || form.hasAttribute('data-no-guard')) return;
                form.addEventListener('submit', function(event) {
                    if (form.dataset.submitting === '1') {
                        event.preventDefault();
                        return;
                    }
                    form.dataset.submitting = '1';
                    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function(btn) {
                        btn.disabled = true;
                        btn.classList.add('opacity-60', 'cursor-not-allowed');
                        if (btn.tagName === 'BUTTON' && !btn.dataset.originalHtml) {
                            btn.dataset.originalHtml = btn.innerHTML;
                            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin mr-2"></i>Please wait…';
                        }
                    });
                });
            });
        })();
    </script>

    @stack('scripts')
</body>

</html>
