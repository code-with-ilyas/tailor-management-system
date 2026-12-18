<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', ($activeBranch->name ?? config('app.name', 'Tailor Studio')) . ' - Bespoke Tailoring')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
        .product-card {
            transition: all 0.3s ease;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 14px 30px -8px rgba(20, 20, 24, 0.15);
        }
    </style>
    @stack('styles')
</head>

<body class="bg-[#f8f8fa] text-gray-900 min-h-screen flex flex-col">

    @include('layouts.partials.header')

    <main class="flex-1 py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
                    <i class="fas fa-check-circle text-emerald-600"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm flex items-center gap-2">
                    <i class="fas fa-exclamation-circle text-red-600"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    @include('layouts.partials.footer')

    <script>
        function updateCartCount() {
            fetch('{{ route('ecommerce.cart.count') }}')
                .then(res => res.json())
                .then(data => {
                    document.querySelectorAll('.cart-count-badge, #cart-count').forEach(el => {
                        el.innerText = data.count;
                    });
                }).catch(() => {});
        }
    </script>

    @stack('scripts')
</body>

</html>
