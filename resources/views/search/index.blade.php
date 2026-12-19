@extends('layouts.master')

@section('title', 'Search')
@section('page_title', 'Global Search')
@section('page_subtitle', 'Name, phone ya Tracking ID se seedha Customer Page')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <form method="GET" action="{{ route('search.index') }}" class="bg-white rounded-3xl shadow-sm border border-gray-100 p-5 sm:p-6">
        <label for="global-search-page-q" class="block text-sm font-extrabold text-gray-900 mb-2">Search name, phone or Tracking ID</label>
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <i class="fas fa-search absolute left-4 top-3.5 text-gray-400"></i>
                <input id="global-search-page-q" type="text" name="q" value="{{ $q }}" autocomplete="off" autofocus
                    placeholder="Search name, phone or Tracking ID…"
                    class="w-full pl-11 pr-4 py-3 border border-gray-200 rounded-2xl text-sm focus:outline-none focus:border-amber-500">
            </div>
            <button type="submit" class="px-6 py-3 rounded-2xl bg-[#141418] text-amber-400 text-sm font-extrabold hover:bg-gray-900 transition">Search</button>
        </div>
        <p class="text-xs text-gray-500 mt-3">Examples: <span class="font-semibold">Ali Raza</span> · <span class="font-semibold">0300 1234567</span> · <span class="font-semibold">TRK-7K9X2P4M</span> · <span class="font-semibold">ORD-00001</span> · Card No. <span class="font-semibold">12</span></p>
    </form>

    @if($q === '')
        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-8 text-center">
            <i class="fas fa-search text-4xl text-gray-300"></i>
            <p class="text-gray-600 mt-3 font-semibold">Upar naam, number ya Tracking ID likhen — customer seedha khul jayega.</p>
            <div class="flex flex-wrap justify-center gap-3 mt-5">
                <a href="{{ route('customers.create') }}" class="px-4 py-2.5 rounded-xl bg-[#141418] text-amber-400 text-xs font-extrabold hover:bg-gray-900"><i class="fas fa-user-plus mr-1"></i> New Customer</a>
                <a href="{{ route('orders.create') }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-extrabold hover:bg-emerald-500"><i class="fas fa-plus mr-1"></i> New Order</a>
            </div>
        </div>
    @elseif($results['total'] === 0)
        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-8 text-center">
            <i class="fas fa-user-slash text-4xl text-gray-300"></i>
            <p class="text-gray-700 mt-3 font-extrabold">No results for "{{ $q }}"</p>
            <p class="text-sm text-gray-500 mt-1">Naam ki spelling, number ke digits ya Tracking ID dobara check karen.</p>
            <div class="flex flex-wrap justify-center gap-3 mt-5">
                <a href="{{ route('customers.create') }}" class="px-4 py-2.5 rounded-xl bg-[#141418] text-amber-400 text-xs font-extrabold hover:bg-gray-900"><i class="fas fa-user-plus mr-1"></i> New Customer</a>
                <a href="{{ route('orders.create') }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-extrabold hover:bg-emerald-500"><i class="fas fa-plus mr-1"></i> New Order</a>
            </div>
        </div>
    @else
        <p class="text-sm text-gray-600"><strong>{{ $results['total'] }}</strong> result(s) for "<strong>{{ $q }}</strong>" — kisi par bhi click karen, Customer Page khul jayega.</p>

        @foreach([['customers', 'Customers', 'fa-users'], ['orders', 'Orders', 'fa-shopping-bag'], ['measurements', 'Measurements', 'fa-ruler-combined']] as [$key, $label, $icon])
            @if($results[$key]->isNotEmpty())
                <section class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="px-5 sm:px-6 py-4 border-b border-gray-100 bg-[#faf9f6]">
                        <h3 class="font-extrabold text-gray-900"><i class="fas {{ $icon }} text-amber-600 mr-2"></i>{{ $label }}</h3>
                    </div>
                    <div class="divide-y divide-gray-100">
                        @foreach($results[$key] as $item)
                            <a href="{{ $item['url'] }}" class="flex items-center justify-between gap-4 px-5 sm:px-6 py-4 hover:bg-amber-50 transition">
                                <div class="min-w-0">
                                    <p class="font-extrabold text-gray-900 truncate">{{ $item['title'] }}</p>
                                    <p class="text-xs text-gray-500 truncate mt-0.5">{{ $item['subtitle'] }}</p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    @if(!empty($item['status_badge']))
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold {{ $item['status_badge'] }}">{{ $item['meta'] }}</span>
                                    @elseif(!empty($item['meta']))
                                        <span class="text-xs font-bold text-gray-600">{{ $item['meta'] }}</span>
                                    @endif
                                    <i class="fas fa-chevron-right text-gray-300 text-xs"></i>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach
    @endif
</div>
@endsection
