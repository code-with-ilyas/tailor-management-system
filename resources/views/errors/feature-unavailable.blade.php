@extends('layouts.ecommerce')

@section('title', 'Not Available')

@section('content')
<div class="max-w-xl mx-auto bg-white rounded-3xl shadow-lg border border-gray-100 p-8 text-center">
    <div class="w-14 h-14 mx-auto rounded-2xl bg-[#141418] text-amber-400 flex items-center justify-center text-xl">
        <i class="fas fa-lock"></i>
    </div>
    <h2 class="mt-4 text-xl font-bold text-gray-900">{{ $label }} is not available</h2>
    <p class="mt-2 text-sm text-gray-500">{{ $message }}</p>
    <a href="{{ route('home') }}" class="inline-block mt-6 bg-[#141418] text-amber-400 font-semibold px-6 py-3 rounded-xl text-sm">Back to Home</a>
</div>
@endsection
