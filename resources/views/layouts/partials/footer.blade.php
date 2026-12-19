@php
    $siteData = $site ?? \App\Services\TenantContext::allFor();
    $footerTitle = $siteData['footer_title'] ?? ($activeBranch->name ?? 'Bespoke Tailor');
    $footerDesc = $siteData['footer_description'] ?? 'Luxury bespoke tailoring combining traditional craftsmanship with modern precision.';
    $footerEmail = $siteData['footer_email'] ?? ($activeBranch->email ?? 'support@bespoketailor.com');
@endphp
<footer class="bg-[#141418] text-gray-300 border-t border-amber-500/20 mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">

            <!-- Brand Column -->
            <div>
                <div class="flex items-center gap-2.5 mb-4">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-amber-400 to-amber-600 flex items-center justify-center text-[#141418]">
                        <i class="fas fa-cut"></i>
                    </div>
                    <span class="text-xl font-bold text-white">{{ $footerTitle }}</span>
                </div>
                <p class="text-sm text-gray-400 leading-relaxed">{{ $footerDesc }}</p>
            </div>

            <!-- Quick Links -->
            <div>
                <h3 class="text-amber-400 font-semibold mb-4 text-sm uppercase tracking-wider">Quick Links</h3>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('home') }}" class="hover:text-amber-300 transition">Home</a></li>
                    <li><a href="{{ storefront_route('shop') }}" class="hover:text-amber-300 transition">Designs Catalog</a></li>
                    <li><a href="{{ storefront_route('track-order') }}" class="hover:text-amber-300 transition">Track Order</a></li>
                    <li><a href="{{ route('about-us') }}" class="hover:text-amber-300 transition">About Us</a></li>
                </ul>
            </div>

            <!-- Portal Links (Hide Login/Register when logged in) -->
            <div>
                <h3 class="text-amber-400 font-semibold mb-4 text-sm uppercase tracking-wider">Account</h3>
                <ul class="space-y-2 text-sm">
                    @auth
                        @if(!auth()->user()->isCustomer())
                            <li><a href="{{ auth()->user()->isMasterAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="hover:text-amber-300 transition">Dashboard</a></li>
                        @else
                            <li><a href="{{ storefront_route('account') }}" class="hover:text-amber-300 transition">My Account</a></li>
                        @endif
                        <li>
                            <form action="{{ route('logout') }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="text-red-400 hover:text-red-300 transition">Sign Out</button>
                            </form>
                        </li>
                    @else
                        <li><a href="{{ route('login') }}" class="hover:text-amber-300 transition">Login</a></li>
                    @endauth
                    <li><a href="{{ route('contact-us') }}" class="hover:text-amber-300 transition">Contact Us</a></li>
                </ul>
            </div>

            <!-- Contact Info -->
            <div>
                <h3 class="text-amber-400 font-semibold mb-4 text-sm uppercase tracking-wider">Contact</h3>
                <ul class="space-y-2.5 text-sm text-gray-400">
                    @if($activeBranch?->phone)
                        <li><i class="fas fa-phone-alt text-amber-400 mr-2"></i> {{ $activeBranch->phone }}</li>
                    @endif
                    @if($activeBranch?->whatsapp)
                        <li><i class="fab fa-whatsapp text-amber-400 mr-2"></i> {{ $activeBranch->whatsapp }}</li>
                    @endif
                    <li><i class="fas fa-envelope text-amber-400 mr-2"></i> {{ $footerEmail }}</li>
                    @if($activeBranch?->address)
                        <li><i class="fas fa-map-marker-alt text-amber-400 mr-2"></i> {{ $activeBranch->address }}{{ $activeBranch->city ? ', ' . $activeBranch->city : '' }}</li>
                    @endif
                </ul>
            </div>
        </div>

        <div class="border-t border-white/10 mt-10 pt-6 flex flex-col sm:flex-row justify-between items-center gap-3 text-sm text-gray-500">
            <p>&copy; {{ date('Y') }} {{ $footerTitle }}. All rights reserved.</p>
            @if(($allBranches ?? collect())->count() > 1)
                <p class="text-xs text-gray-400">Serving across {{ $allBranches->count() }} branches</p>
            @endif
        </div>
    </div>
</footer>
