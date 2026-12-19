<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Start Free Trial - Bespoke Tailor</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-[#0e0e12] text-gray-100 min-h-screen flex items-center justify-center p-4 lg:p-8 relative overflow-x-hidden">
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_left,_rgba(245,158,11,0.12),_transparent_45%),radial-gradient(circle_at_bottom_right,_rgba(245,158,11,0.08),_transparent_45%)] pointer-events-none"></div>

    <div class="max-w-6xl w-full grid grid-cols-1 lg:grid-cols-12 rounded-3xl overflow-hidden shadow-2xl border border-amber-500/20 relative z-10 bg-[#141418]">
        <div class="lg:col-span-5 p-8 lg:p-12 flex flex-col justify-between bg-gradient-to-br from-[#141418] via-[#1b1b22] to-[#121216] border-b lg:border-b-0 lg:border-r border-amber-500/15">
            <div>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-widest text-amber-400 hover:text-amber-300 transition">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>
                <div class="mt-10 flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-400 to-amber-600 text-[#141418] flex items-center justify-center shadow-lg">
                        <i class="fas fa-cut text-xl"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold text-white tracking-tight">Bespoke Tailor</h1>
                        <p class="text-xs uppercase tracking-widest text-amber-400">Tailor Shop Software</p>
                    </div>
                </div>
                <h2 class="text-3xl font-bold text-white mt-8 leading-snug">Run your whole tailor shop from one dashboard.</h2>
                <p class="text-gray-400 text-sm mt-3 leading-relaxed">Orders, measurements, cutting and stitching tracking, customer baqaya, staff payouts, cash closing and your own online shop — ready in one minute.</p>

                <div class="mt-8 rounded-2xl border border-amber-500/25 bg-amber-500/10 p-5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-widest text-amber-300">{{ $starterPlan?->name ?? 'Starter' }} Plan</p>
                            <p class="text-2xl font-bold text-white mt-1">{{ $trialDays }} Days Free</p>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-amber-500 text-[#141418] text-xs font-bold">No card needed</span>
                    </div>
                    <ul class="mt-4 space-y-2 text-sm text-gray-200">
                        <li><i class="fas fa-check text-amber-400 mr-2"></i>{{ $starterPlan?->branch_limit ? $starterPlan->branch_limit . ' shop branch' : 'Shop branch included' }}</li>
                        <li><i class="fas fa-check text-amber-400 mr-2"></i>{{ $starterPlan?->user_limit ? 'Up to ' . $starterPlan->user_limit . ' staff users' : 'Staff users included' }}</li>
                        <li><i class="fas fa-check text-amber-400 mr-2"></i>{{ $starterPlan?->monthly_order_limit ? 'Up to ' . number_format($starterPlan->monthly_order_limit) . ' orders per month' : 'Orders included' }}</li>
                        <li><i class="fas fa-check text-amber-400 mr-2"></i>Starter designs and expense heads added automatically</li>
                    </ul>
                </div>
            </div>
            <div class="mt-10 space-y-3 pt-6 border-t border-white/10 text-xs text-gray-300">
                <div class="flex items-center gap-3"><span class="w-7 h-7 rounded-lg bg-amber-500/15 text-amber-400 flex items-center justify-center"><i class="fas fa-store"></i></span><span>Your own shop link: /shop/your-shop-name</span></div>
                <div class="flex items-center gap-3"><span class="w-7 h-7 rounded-lg bg-amber-500/15 text-amber-400 flex items-center justify-center"><i class="fas fa-shield-alt"></i></span><span>Your shop data stays separate from every other shop</span></div>
            </div>
        </div>

        <div class="lg:col-span-7 bg-white text-gray-900 p-8 lg:p-12">
            <div class="mb-6">
                <span class="text-xs font-bold uppercase tracking-widest text-amber-600">Register Your Shop</span>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">Start Your Free Trial</h3>
                <p class="text-sm text-gray-500 mt-1">{{ $autoApprove ? 'Your trial starts immediately after registration.' : 'Your shop will start after platform approval.' }}</p>
            </div>

            @if(session('error'))
                <div class="mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('shop.register.store') }}" class="space-y-4">
                @csrf
                {!! \App\Support\FormToken::field('shop-register') !!}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="shop_name" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Shop Name</label>
                        <input id="shop_name" name="shop_name" type="text" value="{{ old('shop_name') }}" placeholder="e.g. Al-Noor Tailors" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 @error('shop_name') border-red-500 @enderror" required autofocus>
                        @error('shop_name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="owner_name" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Owner Name</label>
                        <input id="owner_name" name="owner_name" type="text" value="{{ old('owner_name') }}" placeholder="Your full name" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 @error('owner_name') border-red-500 @enderror" required>
                        @error('owner_name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Login Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 @error('email') border-red-500 @enderror" required>
                        @error('email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="phone" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">WhatsApp / Phone</label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="0300 0000000" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 @error('phone') border-red-500 @enderror">
                        @error('phone')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="branch_name" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Main Branch Name</label>
                        <input id="branch_name" name="branch_name" type="text" value="{{ old('branch_name', 'Main Branch') }}" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 @error('branch_name') border-red-500 @enderror">
                        @error('branch_name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="city" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">City</label>
                        <input id="city" name="city" type="text" value="{{ old('city', 'Lahore') }}" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 @error('city') border-red-500 @enderror">
                        @error('city')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Password</label>
                        <input id="password" name="password" type="password" placeholder="Minimum 8 characters" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 @error('password') border-red-500 @enderror" required>
                        @error('password')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Confirm Password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Repeat password" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500" required>
                    </div>
                </div>

                <label class="flex items-start gap-3 rounded-xl bg-gray-50 border border-gray-200 p-3 text-sm text-gray-600">
                    <input type="checkbox" name="terms" value="1" class="mt-1 rounded border-gray-300 text-amber-600" required>
                    <span>I agree to use Bespoke Tailor for my shop and understand the trial is {{ $trialDays }} days on the {{ $starterPlan?->name ?? 'Starter' }} plan.</span>
                </label>
                @error('terms')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror

                <button type="submit" class="w-full py-3.5 bg-[#141418] text-amber-400 font-bold rounded-xl hover:bg-gray-900 transition shadow-lg text-sm tracking-wide">
                    Create My Shop <i class="fas fa-store ml-2"></i>
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-gray-100 text-center text-xs text-gray-500">
                Already registered?
                <a href="{{ route('login') }}" class="text-amber-600 font-semibold hover:underline ml-1">Sign In</a>
            </div>
        </div>
    </div>
</body>
</html>
