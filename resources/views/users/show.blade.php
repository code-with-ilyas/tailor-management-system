@extends('layouts.master')

@section('title', 'User Details - Tailor Management System')
@section('page_title', 'User Details')
@section('page_subtitle', 'View user information and activity')

@section('content')

<div class="space-y-6">
    
    <!-- User Profile Card -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        
        <!-- Header -->
        <div class="px-6 py-5 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-white">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-20 h-20 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 flex items-center justify-center shadow-md">
                        <span class="text-3xl font-bold text-white">{{ substr($user->name, 0, 2) }}</span>
                    </div>
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">{{ $user->name }}</h2>
                        <p class="text-sm text-gray-500">{{ $user->email }}</p>
                        @if($user->id == auth()->id())
                        <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                            <i class="fas fa-user-check mr-1"></i> Current User
                        </span>
                        @endif
                    </div>
                </div>
                <div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium {{ $user->role_badge }}">
                        <i class="fas 
                            {{ $user->role == 'admin' ? 'fa-crown' : '' }}
                            {{ $user->role == 'manager' ? 'fa-user-tie' : '' }}
                            {{ $user->role == 'tailor' ? 'fa-cut' : '' }}
                            {{ $user->role == 'cashier' ? 'fa-cash-register' : '' }} mr-1"></i>
                        {{ ucfirst($user->role) }}
                    </span>
                </div>
            </div>
        </div>
        
        <!-- User Information -->
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                
                <div class="space-y-4">
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-xs text-gray-500 uppercase">Contact Information</p>
                        <div class="mt-2 space-y-2">
                            <p class="text-sm">
                                <i class="fas fa-envelope text-gray-400 w-5"></i>
                                {{ $user->email }}
                            </p>
                            <p class="text-sm">
                                <i class="fas fa-phone text-gray-400 w-5"></i>
                                {{ $user->phone ?? 'Not provided' }}
                            </p>
                            <p class="text-sm">
                                <i class="fas fa-map-marker-alt text-gray-400 w-5"></i>
                                {{ $user->address ?? 'Not provided' }}
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="space-y-4">
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-xs text-gray-500 uppercase">Account Information</p>
                        <div class="mt-2 space-y-2">
                            <p class="text-sm">
                                <i class="fas fa-calendar-alt text-gray-400 w-5"></i>
                                Member since: {{ $user->created_at->format('d M Y') }}
                            </p>
                            <p class="text-sm">
                                <i class="fas fa-clock text-gray-400 w-5"></i>
                                Last updated: {{ $user->updated_at->format('d M Y') }}
                            </p>
                            <p class="text-sm">
                                <i class="fas fa-sign-in-alt text-gray-400 w-5"></i>
                                Last login: {{ $user->last_login_at ? \Carbon\Carbon::parse($user->last_login_at)->diffForHumans() : 'Never' }}
                            </p>
                            <p class="text-sm">
                                <i class="fas fa-flag-checkered text-gray-400 w-5"></i>
                                Status: 
                                @if($user->is_active)
                                    <span class="text-green-600">Active</span>
                                @else
                                    <span class="text-red-600">Inactive</span>
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
                
            </div>
            
            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-blue-50 rounded-lg p-4 text-center">
                    <p class="text-sm text-gray-500">Orders Processed</p>
                    <p class="text-2xl font-bold text-blue-600">{{ $user->orders->count() }}</p>
                </div>
                <div class="bg-green-50 rounded-lg p-4 text-center">
                    <p class="text-sm text-gray-500">Payments Recorded</p>
                    <p class="text-2xl font-bold text-green-600">{{ $user->payments->count() }}</p>
                </div>
                <div class="bg-purple-50 rounded-lg p-4 text-center">
                    <p class="text-sm text-gray-500">Status Changes</p>
                    <p class="text-2xl font-bold text-purple-600">{{ $user->statusLogs->count() }}</p>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="mt-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-3 flex items-center gap-2">
                    <i class="fas fa-history text-blue-500"></i>
                    Recent Activity
                </h3>
                
                <div class="space-y-2">
                    @forelse($user->statusLogs->take(5) as $log)
                    <div class="flex items-start gap-3 p-3 bg-gray-50 rounded-lg">
                        <div class="w-2 h-2 mt-2 rounded-full bg-blue-500"></div>
                        <div class="flex-1">
                            <p class="font-medium text-gray-800">Order #{{ $log->order->order_number }} - {{ ucfirst(str_replace('_', ' ', $log->status)) }}</p>
                            <p class="text-sm text-gray-500">{{ $log->created_at->format('d M Y, h:i A') }}</p>
                        </div>
                    </div>
                    @empty
                    <div class="text-center text-gray-500 py-4">
                        No recent activity
                    </div>
                    @endforelse
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="flex gap-3 pt-6 mt-6 border-t border-gray-200">
                <a href="{{ route('users.edit', $user) }}" 
                   class="inline-flex items-center gap-2 bg-yellow-600 hover:bg-yellow-700 text-white px-5 py-2.5 rounded-lg transition">
                    <i class="fas fa-edit"></i>
                    <span>Edit User</span>
                </a>
                <a href="{{ route('users.index') }}" 
                   class="inline-flex items-center gap-2 bg-gray-500 hover:bg-gray-600 text-white px-5 py-2.5 rounded-lg transition">
                    <i class="fas fa-arrow-left"></i>
                    <span>Back to Users</span>
                </a>
            </div>
            
        </div>
    </div>
    
</div>

@endsection