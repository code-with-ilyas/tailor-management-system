@extends('layouts.master')

@section('title', 'Add Customer - Tailor Management System')
@section('page_title', 'Add Customer')
@section('page_subtitle', 'Create a new customer record')

@section('content')

<div class="max-w-3xl mx-auto">
    
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        
        <!-- Form Header -->
        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-white">
            <div class="flex items-center gap-2">
                <i class="fas fa-user-plus text-blue-500 text-xl"></i>
                <h2 class="text-lg font-semibold text-gray-800">Customer Information</h2>
            </div>
        </div>
        
        <!-- Form Body -->
        <div class="p-6">
            <form action="{{ route('customers.store') }}" method="POST">
                @csrf
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    
                    <!-- Name -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-user mr-1 text-gray-400"></i> Full Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               name="name" 
                               value="{{ old('name') }}"
                               placeholder="Enter customer name"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 @error('name') border-red-500 @enderror"
                               required>
                        @error('name')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- Phone -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-phone mr-1 text-gray-400"></i> Phone Number <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               name="phone" 
                               value="{{ old('phone') }}"
                               placeholder="e.g., 0501234567"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 @error('phone') border-red-500 @enderror"
                               required>
                        @error('phone')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- Email -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-envelope mr-1 text-gray-400"></i> Email Address
                        </label>
                        <input type="email" 
                               name="email" 
                               value="{{ old('email') }}"
                               placeholder="customer@example.com"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 @error('email') border-red-500 @enderror">
                        @error('email')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- City -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-city mr-1 text-gray-400"></i> City
                        </label>
                        <input type="text"
                               name="city"
                               value="{{ old('city') }}"
                               placeholder="Enter city"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-amber-500">
                    </div>

                    <!-- WhatsApp Number -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fab fa-whatsapp mr-1 text-emerald-500"></i> WhatsApp Number
                        </label>
                        <input type="text"
                               name="whatsapp_number"
                               value="{{ old('whatsapp_number') }}"
                               placeholder="e.g., +92 300 0000000"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-amber-500">
                    </div>

                    <!-- Assigned Shop / Branch -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-store mr-1 text-amber-500"></i> Assigned Shop / Branch
                        </label>
                        <select name="branch_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-amber-500">
                            <option value="">All Shops (Any Branch)</option>
                            @foreach(($branches ?? \App\Models\Branch::active()->get()) as $branch)
                                <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }} ({{ $branch->city }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    
                    <!-- Address (Full Width) -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-map-marker-alt mr-1 text-gray-400"></i> Address
                        </label>
                        <textarea name="address" 
                                  rows="2" 
                                  placeholder="Enter complete address"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">{{ old('address') }}</textarea>
                        @error('address')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- Opening Balance -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-wallet mr-1 text-amber-500"></i> Opening Balance / Baqaya (Rs)
                        </label>
                        <input type="number" name="opening_balance" step="0.01" value="{{ old('opening_balance', 0) }}"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-amber-500 @error('opening_balance') border-red-500 @enderror"
                               {{ auth()->user()->hasRole(['master_admin', 'admin']) ? '' : 'disabled' }}>
                        <p class="text-xs text-gray-500 mt-1">Positive = customer owes the shop. Negative = advance credit. Admin only.</p>
                        @error('opening_balance')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>

                    <!-- Notes -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-sticky-note mr-1 text-gray-400"></i> Notes
                        </label>
                        <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Optional customer note"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-amber-500">
                    </div>
                    
                    <!-- Status -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-toggle-on mr-1 text-gray-400"></i> Status
                        </label>
                        <div class="flex items-center">
                            <label class="inline-flex items-center mr-4">
                                <input type="radio" name="is_active" value="1" class="form-radio text-blue-600" checked>
                                <span class="ml-2 text-sm text-gray-700">Active</span>
                            </label>
                            <label class="inline-flex items-center">
                                <input type="radio" name="is_active" value="0" class="form-radio text-red-600">
                                <span class="ml-2 text-sm text-gray-700">Inactive</span>
                            </label>
                        </div>
                    </div>
                    
                </div>
                
                <!-- Form Actions -->
                <div class="flex gap-3 pt-6 mt-4 border-t border-gray-200">
                    <button type="submit" 
                            class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg font-medium transition duration-200 flex items-center gap-2">
                        <i class="fas fa-save"></i>
                        <span>Save Customer</span>
                    </button>
                    <a href="{{ route('customers.index') }}" 
                       class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2.5 rounded-lg font-medium transition duration-200 flex items-center gap-2">
                        <i class="fas fa-times"></i>
                        <span>Cancel</span>
                    </a>
                </div>
                
            </form>
        </div>
        
    </div>
    
</div>

@endsection