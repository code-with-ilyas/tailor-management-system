<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $activeBranch->name ?? config('app.name', 'Tailor Studio') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-[#141418] text-gray-100 min-h-screen flex flex-col justify-center items-center p-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-6">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-amber-400 to-amber-600 flex items-center justify-center text-[#141418] shadow-lg">
                    <i class="fas fa-cut text-xl"></i>
                </div>
                <span class="text-xl font-bold text-white">{{ $activeBranch->name ?? config('app.name', 'Tailor Studio') }}</span>
            </a>
        </div>
        <div class="bg-white text-gray-900 rounded-2xl shadow-2xl border border-amber-500/20 p-6 sm:p-8">
            {{ $slot }}
        </div>
    </div>
</body>
</html>
