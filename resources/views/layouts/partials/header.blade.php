@php
    $siteData = $site ?? \App\Services\TenantContext::allFor();
    $brandName = $siteData['brand_name'] ?? 'Bespoke';
    $brandAccent = $siteData['brand_accent'] ?? 'Tailor';
    $customSections = $siteData['custom_sections_decoded'] ?? [];
    $branchesList = $allBranches ?? collect();
@endphp
<header class="sticky top-0 z-50 bg-[#141418]/95 backdrop-blur-md border-b border-amber-500/20 shadow-lg text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 lg:h-20">

            <!-- Brand Logo & Name -->
            <a href="{{ route('home') }}" class="flex items-center gap-3 group min-w-0">
                @if(!empty($siteData['brand_logo']))
                    <img src="{{ asset('uploads/branding/' . $siteData['brand_logo']) }}" alt="Logo" class="w-10 h-10 rounded-xl object-cover border border-amber-500/40 shrink-0">
                @else
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-400 to-amber-600 flex items-center justify-center text-[#141418] shadow-md group-hover:scale-105 transition-transform shrink-0">
                        <i class="fas fa-cut text-lg"></i>
                    </div>
                @endif
                <div class="min-w-0">
                    <span class="text-lg lg:text-xl font-bold tracking-wide text-white truncate block">
                        {{ $brandName }} <span class="text-amber-400">{{ $brandAccent }}</span>
                    </span>
                    @if($activeBranch?->city)
                        <span class="block text-[11px] uppercase tracking-widest text-gray-400 truncate">{{ $activeBranch->city }}</span>
                    @endif
                </div>
            </a>

            <!-- Desktop Navigation (with Auto-Added Custom Section Links) -->
            <nav class="hidden md:flex items-center gap-1">
                <a href="{{ route('home') }}" class="px-3.5 py-2 text-sm font-medium rounded-full transition {{ request()->routeIs('home') || request()->is('/') ? 'bg-amber-500/20 text-amber-300' : 'text-gray-300 hover:text-white hover:bg-white/5' }}">Home</a>
                <a href="{{ storefront_route('shop') }}" class="px-3.5 py-2 text-sm font-medium rounded-full transition {{ request()->routeIs(['ecommerce.shop', 'storefront.shop']) ? 'bg-amber-500/20 text-amber-300' : 'text-gray-300 hover:text-white hover:bg-white/5' }}">Designs</a>
                <a href="{{ storefront_route('track-order') }}" class="px-3.5 py-2 text-sm font-medium rounded-full transition {{ request()->routeIs(['ecommerce.track-order', 'storefront.track-order']) ? 'bg-amber-500/20 text-amber-300' : 'text-gray-300 hover:text-white hover:bg-white/5' }}">Track Order</a>
                <a href="{{ storefront_route('booking.public') }}" class="px-3.5 py-2 text-sm font-medium rounded-full transition {{ request()->routeIs(['booking.public', 'ecommerce.booking.public', 'storefront.booking.public']) ? 'bg-amber-500/20 text-amber-300' : 'text-gray-300 hover:text-white hover:bg-white/5' }}">Book Online</a>
                @foreach($customSections as $sec)
                    @if(!empty($sec['nav_label']) && !empty($sec['slug']))
                        <a href="{{ route('home') }}#{{ $sec['slug'] }}" class="px-3.5 py-2 text-sm font-medium rounded-full text-gray-300 hover:text-amber-300 hover:bg-white/5 transition">{{ $sec['nav_label'] }}</a>
                    @endif
                @endforeach
                <a href="{{ route('about-us') }}" class="px-3.5 py-2 text-sm font-medium rounded-full transition {{ request()->routeIs('about-us') ? 'bg-amber-500/20 text-amber-300' : 'text-gray-300 hover:text-white hover:bg-white/5' }}">About</a>
                <a href="{{ route('contact-us') }}" class="px-3.5 py-2 text-sm font-medium rounded-full transition {{ request()->routeIs('contact-us') ? 'bg-amber-500/20 text-amber-300' : 'text-gray-300 hover:text-white hover:bg-white/5' }}">Contact</a>
            </nav>

            <!-- Right Side: Shop Switcher + Cart + Auth -->
            <div class="flex items-center gap-3">
                @if($branchesList->count() > 1)
                <div class="hidden lg:block relative group">
                    <button type="button" class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/5 border border-amber-500/30 text-xs font-medium text-amber-300 hover:bg-white/10 transition">
                        <i class="fas fa-store"></i>
                        <span>{{ $activeBranch?->name ?? 'Select Shop' }}</span>
                        <i class="fas fa-chevron-down text-[10px]"></i>
                    </button>
                    <div class="hidden group-hover:block absolute right-0 mt-2 w-60 bg-[#1c1c22] border border-amber-500/20 rounded-xl shadow-2xl py-2 z-50">
                        <div class="px-3 py-1 text-[10px] uppercase tracking-wider text-gray-400">Switch Shop / Branch</div>
                        @foreach($branchesList as $branchItem)
                            <a href="{{ route('branch.switch', $branchItem) }}"
                               class="flex items-center justify-between px-3 py-2 text-sm hover:bg-amber-500/10 {{ $activeBranch && $activeBranch->id === $branchItem->id ? 'text-amber-400 font-semibold' : 'text-gray-200' }}">
                                <span>{{ $branchItem->name }}</span>
                                <span class="text-xs text-gray-400">{{ $branchItem->city }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
                @endif

                <a href="{{ storefront_route('cart') }}" class="relative group">
                    <div class="p-2 rounded-full bg-white/5 text-gray-200 group-hover:bg-amber-500/20 group-hover:text-amber-300 transition">
                        <i class="fas fa-shopping-bag text-lg"></i>
                    </div>
                    <span class="absolute -top-1 -right-1 bg-amber-500 text-[#141418] text-xs font-bold rounded-full w-5 h-5 flex items-center justify-center shadow-sm">
                        {{ count(\App\Services\StorefrontContext::cart()) }}
                    </span>
                </a>

                <div class="hidden md:flex items-center gap-2">
                    @auth
                        @if(!auth()->user()->isCustomer())
                            <a href="{{ auth()->user()->isMasterAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="px-4 py-2 text-sm font-semibold bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] rounded-full hover:from-amber-400 hover:to-amber-500 transition shadow-sm">
                                Dashboard
                            </a>
                        @else
                            <a href="{{ storefront_route('account') }}" class="px-4 py-2 text-sm font-semibold bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] rounded-full hover:from-amber-400 hover:to-amber-500 transition shadow-sm">
                                My Account
                            </a>
                        @endif
                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button class="px-3 py-2 text-sm font-medium text-red-400 rounded-full hover:bg-red-500/10 transition">Sign Out</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="px-5 py-2 text-sm font-semibold bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] rounded-full hover:from-amber-400 hover:to-amber-500 transition shadow-sm">
                            <i class="fas fa-sign-in-alt mr-1.5"></i> Login
                        </a>
                    @endauth
                </div>

                <button id="mobileMenuBtn" class="md:hidden p-2 rounded-full bg-white/5 text-gray-200">
                    <i class="fas fa-bars text-xl"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Menu -->
    <div id="mobileMenu" class="hidden md:hidden bg-[#1b1b20] border-t border-amber-500/20 shadow-lg">
        <div class="max-w-7xl mx-auto px-4 py-3 space-y-1">
            <a href="{{ route('home') }}" class="block px-3 py-2.5 text-gray-200 rounded-lg hover:bg-white/5">Home</a>
            <a href="{{ storefront_route('shop') }}" class="block px-3 py-2.5 text-gray-200 rounded-lg hover:bg-white/5">Designs</a>
            <a href="{{ storefront_route('track-order') }}" class="block px-3 py-2.5 text-gray-200 rounded-lg hover:bg-white/5">Track Order</a>
            @foreach($customSections as $sec)
                @if(!empty($sec['nav_label']) && !empty($sec['slug']))
                    <a href="{{ route('home') }}#{{ $sec['slug'] }}" class="block px-3 py-2.5 text-gray-200 rounded-lg hover:bg-white/5">{{ $sec['nav_label'] }}</a>
                @endif
            @endforeach
            <a href="{{ route('about-us') }}" class="block px-3 py-2.5 text-gray-200 rounded-lg hover:bg-white/5">About</a>
            <a href="{{ route('contact-us') }}" class="block px-3 py-2.5 text-gray-200 rounded-lg hover:bg-white/5">Contact</a>

            <div class="pt-2 border-t border-white/10">
                @auth
                    @if(!auth()->user()->isCustomer())
                        <a href="{{ route('dashboard') }}" class="block px-3 py-2.5 text-amber-300 font-semibold rounded-lg hover:bg-white/5">Dashboard</a>
                    @else
                        <a href="{{ storefront_route('account') }}" class="block px-3 py-2.5 text-amber-300 font-semibold rounded-lg hover:bg-white/5">My Account</a>
                    @endif
                    <form action="{{ route('logout') }}" method="POST" class="block">
                        @csrf
                        <button class="w-full text-left px-3 py-2.5 text-red-400 rounded-lg hover:bg-red-500/10">Sign Out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="block px-3 py-2.5 text-amber-300 font-semibold rounded-lg hover:bg-white/5">Login</a>
                @endauth
            </div>
        </div>
    </div>
</header>

<script>
    document.getElementById('mobileMenuBtn')?.addEventListener('click', function() {
        document.getElementById('mobileMenu')?.classList.toggle('hidden');
    });
</script>
