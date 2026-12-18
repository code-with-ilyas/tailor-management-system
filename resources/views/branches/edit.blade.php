@extends('layouts.master')

@section('title', 'Edit Shop Branch')
@section('page_title', 'Edit Shop / Branch')

@section('content')
<div class="max-w-3xl mx-auto bg-white rounded-xl shadow-sm border border-gray-100 p-6">
    <form action="{{ route('branches.update', $branch) }}" method="POST" class="space-y-5">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Shop / Branch Name *</label>
                <input type="text" name="name" value="{{ old('name', $branch->name) }}" required class="w-full rounded-lg border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Branch Code *</label>
                <input type="text" name="code" value="{{ old('code', $branch->code) }}" required class="w-full rounded-lg border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                <input type="text" name="phone" value="{{ old('phone', $branch->phone) }}" class="w-full rounded-lg border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">WhatsApp</label>
                <input type="text" name="whatsapp" value="{{ old('whatsapp', $branch->whatsapp) }}" class="w-full rounded-lg border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email', $branch->email) }}" class="w-full rounded-lg border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">City</label>
                <input type="text" name="city" value="{{ old('city', $branch->city) }}" class="w-full rounded-lg border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Country</label>
                <input type="text" name="country" value="{{ old('country', $branch->country) }}" class="w-full rounded-lg border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Opening Hours</label>
                <input type="text" name="opening_hours" value="{{ old('opening_hours', $branch->opening_hours) }}" class="w-full rounded-lg border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Currency Code *</label>
                <select name="currency" class="w-full rounded-lg border-gray-300">
                    <option value="PKR" {{ old('currency', $branch->currency) === 'PKR' ? 'selected' : '' }}>PKR</option>
                    <option value="AED" {{ old('currency', $branch->currency) === 'AED' ? 'selected' : '' }}>AED</option>
                    <option value="USD" {{ old('currency', $branch->currency) === 'USD' ? 'selected' : '' }}>USD</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Currency Symbol *</label>
                <input type="text" name="currency_symbol" value="{{ old('currency_symbol', $branch->currency_symbol) }}" required class="w-full rounded-lg border-gray-300">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
            <textarea name="address" rows="2" class="w-full rounded-lg border-gray-300">{{ old('address', $branch->address) }}</textarea>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Tagline</label>
            <input type="text" name="tagline" value="{{ old('tagline', $branch->tagline) }}" class="w-full rounded-lg border-gray-300">
        </div>

        <div class="flex items-center gap-6">
            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="is_active" value="1" {{ $branch->is_active ? 'checked' : '' }} class="rounded border-gray-300 text-amber-600"> Active
            </label>
            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="is_main" value="1" {{ $branch->is_main ? 'checked' : '' }} class="rounded border-gray-300 text-amber-600"> Main Shop
            </label>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t">
            <a href="{{ route('branches.index') }}" class="px-4 py-2 rounded-lg border text-gray-700 text-sm">Cancel</a>
            <button type="submit" class="px-5 py-2 rounded-lg bg-amber-600 text-white text-sm font-semibold hover:bg-amber-700">Update Shop</button>
        </div>
    </form>
</div>
@endsection
