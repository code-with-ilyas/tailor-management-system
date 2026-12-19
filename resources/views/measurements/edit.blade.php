@extends('layouts.master')

@section('title', 'Edit Measurements - ' . ($activeBranch->name ?? 'Bespoke Tailor'))
@section('page_title', 'Edit Measurement Card')
@section('page_subtitle', $measurement->customer->name ?? 'Customer')

@push('styles')
    @include('measurements.partials.card-css')
@endpush

@section('content')
@if($errors->any())
    <div class="mb-4 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
        <div class="font-bold mb-1">Please fix these measurements:</div>
        <ul class="list-disc ml-5">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="w-full">
    <div class="bg-[#faf9f6] rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-6 lg:p-8">
        <form action="{{ route('measurements.update', $measurement) }}" method="POST">
            @csrf
            @method('PUT')
            @include('measurements.partials.card-form', ['measurement' => $measurement])
        </form>
    </div>
</div>
@endsection
