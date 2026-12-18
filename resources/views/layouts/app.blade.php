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
        @yield('content')
    </main>

    <!-- Footer -->
    @include('layouts.partials.footer')

    @stack('scripts')
</body>

</html>