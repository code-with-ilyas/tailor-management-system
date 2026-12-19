@extends('layouts.ecommerce')

@section('title', 'Create Account - ' . ($activeBranch->name ?? 'Bespoke Tailor'))

@section('content')
<div class="max-w-md mx-auto">
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-8">
        <div class="text-center mb-6">
            <div class="w-14 h-14 mx-auto rounded-full bg-[#141418] flex items-center justify-center mb-3">
                <i class="fas fa-user-plus text-amber-400 text-xl"></i>
            </div>
            <h1 class="text-xl font-bold text-gray-900">Create Your Account</h1>
            <p class="text-sm text-gray-500 mt-1">Save measurements and follow every stitch.</p>
        </div>

        <form method="POST" action="{{ storefront_route('register') }}" class="space-y-4">
            @csrf
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus
                    class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none">
                @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required
                    class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none">
                @error('email') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">Phone / WhatsApp</label>
                <input type="text" id="phone" name="phone" value="{{ old('phone') }}" required
                    class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none">
                @error('phone') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <input type="password" id="password" name="password" required
                    class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none">
                @error('password') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required
                    class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none">
            </div>
            <button type="submit" class="w-full bg-[#141418] hover:bg-gray-900 text-amber-400 py-3 rounded-xl font-bold transition text-sm tracking-wide">
                <i class="fas fa-user-plus mr-2"></i> Create Account
            </button>
        </form>

        <p class="text-center text-sm text-gray-500 mt-6">
            Already have an account?
            <a href="{{ storefront_route('login') }}" class="text-amber-600 font-semibold hover:text-amber-700">Log in</a>
        </p>
    </div>
</div>
@endsection
