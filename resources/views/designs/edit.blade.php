@extends('layouts.master')

@section('title', 'Edit Design - Tailor Management System')
@section('page_title', 'Edit Design')
@section('page_subtitle', 'Update design information')

@section('content')

<div class="max-w-3xl mx-auto">
    
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        
        <!-- Form Header -->
        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-white">
            <div class="flex items-center gap-2">
                <i class="fas fa-tshirt text-yellow-500 text-xl"></i>
                <h2 class="text-lg font-semibold text-gray-800">Edit Design</h2>
                <span class="px-2 py-0.5 text-xs rounded-full bg-gray-200 text-gray-700">
                    ID: {{ $design->id }}
                </span>
            </div>
        </div>
        
        <!-- Form Body -->
        <div class="p-6">
            <form action="{{ route('designs.update', $design) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    
                    <!-- Name -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-tag mr-1 text-gray-400"></i> Design Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               name="name" 
                               value="{{ old('name', $design->name) }}"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 @error('name') border-red-500 @enderror"
                               required>
                        @error('name')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- Category -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-layer-group mr-1 text-gray-400"></i> Category <span class="text-red-500">*</span>
                        </label>
                        <select name="category" 
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 @error('category') border-red-500 @enderror"
                                required>
                            <option value="">Select Category</option>
                            <option value="shirt" {{ old('category', $design->category) == 'shirt' ? 'selected' : '' }}>Shirt</option>
                            <option value="pant" {{ old('category', $design->category) == 'pant' ? 'selected' : '' }}>Pant / Trousers</option>
                            <option value="kurta" {{ old('category', $design->category) == 'kurta' ? 'selected' : '' }}>Kurta</option>
                            <option value="sherwani" {{ old('category', $design->category) == 'sherwani' ? 'selected' : '' }}>Sherwani</option>
                            <option value="waistcoat" {{ old('category', $design->category) == 'waistcoat' ? 'selected' : '' }}>Waistcoat</option>
                            <option value="kameez" {{ old('category', $design->category) == 'kameez' ? 'selected' : '' }}>Kameez</option>
                            <option value="frock" {{ old('category', $design->category) == 'frock' ? 'selected' : '' }}>Frock</option>
                        </select>
                        @error('category')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- Gender -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-venus-mars mr-1 text-gray-400"></i> Gender <span class="text-red-500">*</span>
                        </label>
                        <select name="gender" 
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 @error('gender') border-red-500 @enderror"
                                required>
                            <option value="">Select Gender</option>
                            <option value="male" {{ old('gender', $design->gender) == 'male' ? 'selected' : '' }}>Male</option>
                            <option value="female" {{ old('gender', $design->gender) == 'female' ? 'selected' : '' }}>Female</option>
                            <option value="kids" {{ old('gender', $design->gender) == 'kids' ? 'selected' : '' }}>Kids</option>
                            <option value="unisex" {{ old('gender', $design->gender) == 'unisex' ? 'selected' : '' }}>Unisex</option>
                        </select>
                        @error('gender')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- Price -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-money-bill-wave mr-1 text-gray-400"></i> Price (AED) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" 
                               name="price" 
                               step="0.01"
                               value="{{ old('price', $design->price) }}"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 @error('price') border-red-500 @enderror"
                               required>
                        @error('price')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- Display Order -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-sort-numeric-down mr-1 text-gray-400"></i> Display Order
                        </label>
                        <input type="number" 
                               name="display_order" 
                               value="{{ old('display_order', $design->display_order) }}"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    </div>
                    
                    <!-- Current Image Display -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Current Image</label>
                        @if($design->image)
                            <div class="flex items-center gap-3">
                                <img src="{{ asset('uploads/designs/' . $design->image) }}" alt="{{ $design->name }}" class="w-20 h-20 object-cover rounded-lg border">
                                <span class="text-sm text-gray-500">{{ $design->image }}</span>
                            </div>
                        @else
                            <p class="text-gray-500">No image uploaded</p>
                        @endif
                    </div>
                    
                    <!-- New Image -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-image mr-1 text-gray-400"></i> Change Image
                        </label>
                        <input type="file" 
                               name="image" 
                               accept="image/*"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 file:mr-3 file:py-1 file:px-3 file:rounded file:border-0 file:text-sm file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <p class="text-xs text-gray-500 mt-1">Leave empty to keep current image</p>
                        @error('image')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- Description (Full Width) -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-align-left mr-1 text-gray-400"></i> Description
                        </label>
                        <textarea name="description" 
                                  rows="3" 
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">{{ old('description', $design->description) }}</textarea>
                    </div>
                    
                    <!-- Status -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-toggle-on mr-1 text-gray-400"></i> Status
                        </label>
                        <div class="flex items-center">
                            <label class="inline-flex items-center mr-4">
                                <input type="checkbox" name="is_active" value="1" class="form-checkbox text-blue-600" {{ $design->is_active ? 'checked' : '' }}>
                                <span class="ml-2 text-sm text-gray-700">Active</span>
                            </label>
                        </div>
                    </div>
                    
                </div>
                
                <!-- Form Actions -->
                <div class="flex gap-3 pt-6 mt-4 border-t border-gray-200">
                    <button type="submit" 
                            class="bg-yellow-600 hover:bg-yellow-700 text-white px-6 py-2.5 rounded-lg font-medium transition duration-200 flex items-center gap-2">
                        <i class="fas fa-save"></i>
                        <span>Update Design</span>
                    </button>
                    <a href="{{ route('designs.index') }}" 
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