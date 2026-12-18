<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Confirm Password - Dubai Tailors</title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="bg-gradient-to-br from-gray-50 to-gray-100 min-h-screen flex items-center justify-center py-12 px-4">
    
    <div class="max-w-md w-full">
        
        <!-- Home Button -->
        <div class="mb-4">
            <a href="{{ route('home') }}" class="inline-flex items-center text-gray-600 hover:text-blue-600 transition group">
                <i class="fas fa-arrow-left mr-2 group-hover:-translate-x-1 transition"></i>
                Back to Home
            </a>
        </div>

        <!-- Confirm Password Form -->
        <div class="bg-white rounded-2xl shadow-xl p-8">
            <form method="POST" action="{{ route('password.confirm') }}">
                @csrf

                <!-- Logo -->
                <div class="text-center mb-6">
                    <div class="w-16 h-16 bg-gradient-to-r from-blue-600 to-indigo-600 rounded-2xl flex items-center justify-center mx-auto shadow-lg">
                        <i class="fas fa-lock text-2xl text-white"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900 mt-4">Confirm Password</h2>
                    <p class="text-sm text-gray-600 mt-1">This is a secure area of the application</p>
                </div>

                <!-- Info Message -->
                <div class="mb-4 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                    <p class="text-sm text-blue-700 text-center">
                        <i class="fas fa-shield-alt mr-2"></i>
                        Please confirm your password before continuing.
                    </p>
                </div>

                <!-- Password Field -->
                <div class="mb-6">
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                    <div class="relative">
                        <input 
                            name="password" 
                            type="password" 
                            id="password" 
                            placeholder="Enter your password" 
                            class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('password') border-red-500 @enderror pr-12"
                            required 
                            autocomplete="current-password">
                        <button type="button" id="togglePassword" class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-gray-600">
                            <i class="fas fa-eye-slash"></i>
                        </button>
                    </div>
                    
                    @error('password')
                        <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Confirm Button -->
                <div class="flex items-center justify-end gap-3">
                    <a href="{{ route('home') }}" class="text-sm text-gray-500 hover:text-gray-700 transition">
                        <i class="fas fa-times mr-1"></i> Cancel
                    </a>
                    <button type="submit" class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-6 py-3 rounded-xl font-semibold hover:from-blue-700 hover:to-indigo-700 transition shadow-md">
                        <i class="fas fa-check-circle mr-2"></i> Confirm
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Password Toggle Script -->
    <script>
        const togglePassword = document.getElementById('togglePassword');
        const password = document.getElementById('password');
        
        if (togglePassword && password) {
            togglePassword.addEventListener('click', function() {
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);
                this.querySelector('i').classList.toggle('fa-eye');
                this.querySelector('i').classList.toggle('fa-eye-slash');
            });
        }
    </script>
</body>
</html>