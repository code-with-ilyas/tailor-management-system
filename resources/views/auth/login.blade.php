<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login - {{ $activeBranch->name ?? 'Bespoke Tailor' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>

<body class="bg-[#0e0e12] text-gray-100 min-h-screen flex items-center justify-center p-4 lg:p-8 relative overflow-hidden">
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_left,_rgba(245,158,11,0.12),_transparent_45%),radial-gradient(circle_at_bottom_right,_rgba(245,158,11,0.08),_transparent_45%)] pointer-events-none"></div>

    <div class="max-w-5xl w-full grid grid-cols-1 lg:grid-cols-12 rounded-3xl overflow-hidden shadow-2xl border border-amber-500/20 relative z-10 bg-[#141418]">

        <!-- Left Luxury Atelier Showcase -->
        <div class="lg:col-span-6 p-8 lg:p-12 flex flex-col justify-between bg-gradient-to-br from-[#141418] via-[#1b1b22] to-[#121216] border-b lg:border-b-0 lg:border-r border-amber-500/15">
            <div>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-widest text-amber-400 hover:text-amber-300 transition">
                    <i class="fas fa-arrow-left"></i> Back to Public Storefront
                </a>

                <div class="mt-10 flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-400 to-amber-600 text-[#141418] flex items-center justify-center shadow-lg">
                        <i class="fas fa-cut text-xl"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold text-white tracking-tight">{{ $activeBranch->name ?? 'Bespoke Tailor' }}</h1>
                        <p class="text-xs uppercase tracking-widest text-amber-400">{{ $activeBranch->city ?? 'Management Suite' }}</p>
                    </div>
                </div>

                <h2 class="text-3xl font-bold text-white mt-8 leading-snug">
                    Bespoke Tailoring &amp; Production Control
                </h2>
                <p class="text-gray-400 text-sm mt-3 leading-relaxed">
                    Manage customer measurements, cutting master &amp; tailor assignments, multi-branch operations, and live financial ledgers from one unified workspace.
                </p>
            </div>

            <div class="mt-10 space-y-3 pt-6 border-t border-white/10">
                <div class="flex items-center gap-3 text-xs text-gray-300">
                    <span class="w-7 h-7 rounded-lg bg-amber-500/15 text-amber-400 flex items-center justify-center"><i class="fas fa-shield-alt"></i></span>
                    <span>Role-Based Access Control &amp; Encrypted Sessions</span>
                </div>
                <div class="flex items-center gap-3 text-xs text-gray-300">
                    <span class="w-7 h-7 rounded-lg bg-amber-500/15 text-amber-400 flex items-center justify-center"><i class="fas fa-store"></i></span>
                    <span>Multi-Shop / Multi-Branch Synced Operations</span>
                </div>
            </div>
        </div>

        <!-- Right Sign-In Form -->
        <div class="lg:col-span-6 bg-white text-gray-900 p-8 lg:p-12 flex flex-col justify-center">
            <div class="mb-7">
                <span class="text-xs font-bold uppercase tracking-widest text-amber-600">Staff &amp; Admin Portal</span>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">Sign In to Your Account</h3>
                <p class="text-sm text-gray-500 mt-1">Enter your authorized staff credentials below.</p>
            </div>

            @if(session('status'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm mb-5">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Email Address</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-gray-400">
                            <i class="fas fa-envelope text-sm"></i>
                        </span>
                        <input
                            name="email"
                            type="email"
                            id="email"
                            placeholder="admin@tailorshop.com"
                            value="{{ old('email') }}"
                            class="w-full pl-11 pr-4 py-3 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500 @error('email') border-red-500 @enderror"
                            required
                            autofocus>
                    </div>
                    @error('email')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-gray-600 mb-1.5">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-gray-400">
                            <i class="fas fa-lock text-sm"></i>
                        </span>
                        <input
                            name="password"
                            type="password"
                            id="password"
                            placeholder="••••••••"
                            class="w-full pl-11 pr-12 py-3 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500 @error('password') border-red-500 @enderror"
                            required>
                        <button type="button" id="togglePassword" class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-gray-700">
                            <i class="fas fa-eye-slash text-sm"></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="inline-flex items-center gap-2 text-gray-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                        <span>Keep me signed in</span>
                    </label>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="text-amber-600 hover:text-amber-700 font-semibold text-xs">Forgot Password?</a>
                    @endif
                </div>

                <button type="submit" class="w-full py-3.5 bg-[#141418] text-amber-400 font-bold rounded-xl hover:bg-gray-900 transition shadow-lg text-sm tracking-wide">
                    Sign In to Dashboard <i class="fas fa-arrow-right ml-2"></i>
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-gray-100 text-center text-xs text-gray-500">
                Are you a customer?
                <a href="{{ route('ecommerce.login') }}" class="text-amber-600 font-semibold hover:underline ml-1">Go to Customer Portal</a>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('togglePassword')?.addEventListener('click', function() {
            const input = document.getElementById('password');
            const icon = this.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            }
        });
    </script>
</body>

</html>
