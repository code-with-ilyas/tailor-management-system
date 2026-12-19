<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', ($activeBranch->name ?? config('app.name', 'Tailor Studio')) . ' - Bespoke Tailoring')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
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
            fetch('{{ storefront_route('cart.count') }}')
                .then(res => res.json())
                .then(data => {
                    document.querySelectorAll('.cart-count-badge, #cart-count').forEach(el => {
                        el.innerText = data.count;
                    });
                }).catch(() => {});
        }

        // Double-submit guard for checkout/cart/auth forms.
        document.querySelectorAll('form').forEach(function(form) {
            var method = (form.getAttribute('method') || 'GET').toUpperCase();
            if (method === 'GET' || form.hasAttribute('data-no-guard')) return;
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
    </script>

    @stack('scripts')
</body>

</html>
