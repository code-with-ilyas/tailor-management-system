<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Forgot Password - Dubai Tailors</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>

<body class="bg-gradient-to-br from-gray-50 to-gray-100 min-h-screen flex items-center justify-center py-12 px-4">

    <div class="max-w-md w-full">

        <!-- Home Button -->
        <div class="mb-3">
            <a href="{{ route('home') }}" class="text-sm text-gray-500 hover:text-blue-600">
                <i class="fas fa-home mr-1"></i> Home
            </a>
        </div>

        <!-- Forgot Password Form -->
        <div class="bg-white rounded-2xl shadow-xl p-8">
            <form method="POST" action="{{ route('password.email') }}">
                @csrf

                <!-- Logo -->
                <div class="text-center mb-6">
                    <div class="w-16 h-16 bg-gradient-to-r from-blue-600 to-indigo-600 rounded-2xl flex items-center justify-center mx-auto shadow-lg">
                        <i class="fas fa-key text-2xl text-white"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900 mt-4">Forgot Password?</h2>
                    <p class="text-sm text-gray-600 mt-1">Reset your password</p>
                </div>

                <!-- Info Message -->
                <div class="mb-4 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                    <p class="text-sm text-blue-700 text-center">
                        <i class="fas fa-info-circle mr-2"></i>
                        No problem! Enter your email and we'll send you a reset link.
                    </p>
                </div>

                <!-- Session Status -->
                @if(session('status'))
                <div class="mb-4 p-3 bg-green-50 border border-green-200 rounded-lg">
                    <p class="text-sm text-green-700 text-center">
                        <i class="fas fa-check-circle mr-2"></i>
                        {{ session('status') }}
                    </p>
                </div>
                @endif

                <!-- Email Field -->
                <div class="mb-6">
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                    <div class="relative">
                        <input
                            name="email"
                            type="email"
                            id="email"
                            placeholder="Enter your email address"
                            value="{{ old('email') }}"
                            class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('email') border-red-500 @enderror"
                            required
                            autofocus>
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-envelope text-gray-400"></i>
                        </div>
                    </div>
                    @error('email')
                    <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Buttons -->
                <div class="flex items-center justify-between gap-3">
                    <a href="{{ route('login') }}" class="text-sm text-gray-500 hover:text-gray-700 transition">
                        <i class="fas fa-chevron-left mr-1"></i> Back to Login
                    </a>
                    <button type="submit" class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-6 py-3 rounded-xl font-semibold hover:from-blue-700 hover:to-indigo-700 transition shadow-md">
                        <i class="fas fa-paper-plane mr-2"></i> Send Reset Link
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>

</html>