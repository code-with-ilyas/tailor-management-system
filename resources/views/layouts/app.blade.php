<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $activeBranch->name ?? config('app.name', 'Tailor Management System') }}</title>

    <!-- Fonts -->

    <!-- Tailwind CSS CDN -->
    

    <!-- Font Awesome -->

    <!-- Custom Tailwind Config -->

    <!-- Your Vite CSS/JS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans antialiased bg-gray-50 min-h-screen flex flex-col">

    <!-- Header -->
    @include('layouts.partials.header')

    <!-- Page Content -->
    <main class="flex-1">
        @if(session('success') || session('error'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
                @if(session('success'))
                    <div class="mb-4 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
                        <i class="fas fa-check-circle mr-2 text-emerald-600"></i>{{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="mb-4 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm">
                        <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
                    </div>
                @endif
            </div>
        @endif
        @yield('content')
    </main>

    <!-- Footer -->
    @include('layouts.partials.footer')

    @stack('scripts')
</body>

</html>