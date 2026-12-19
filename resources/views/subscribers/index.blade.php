@extends('layouts.master')

@section('title', 'Newsletter Subscribers - Bespoke Tailor')
@section('page_title', 'Newsletter Subscribers')
@section('page_subtitle', 'Emails collected from your shop storefront')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-gray-900">Storefront Subscribers</h2>
            <p class="text-sm text-gray-500">Search is live — start typing an email or source.</p>
        </div>
        <a href="{{ route('subscribers.export') }}" class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-[#141418] text-amber-400 text-sm font-bold hover:bg-gray-900 transition">
            <i class="fas fa-file-csv mr-2"></i>Export CSV
        </a>
    </div>

    <form id="subscribers-live-search" method="GET" action="{{ route('subscribers.index') }}" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4" data-live-search data-live-target="#subscribers-results">
        <label for="subscriber-search" class="sr-only">Search subscribers</label>
        <div class="relative">
            <i class="fas fa-search absolute left-4 top-3.5 text-gray-400"></i>
            <input id="subscriber-search" type="search" name="search" value="{{ $search }}" placeholder="Search by email or source..." class="w-full pl-11 pr-4 py-3 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500" autocomplete="off">
        </div>
    </form>

    <div id="subscribers-results">
        @include('subscribers._results')
    </div>
</div>
@endsection
