@extends('layouts.master')

@section('title', 'Measurement & Tailor Slip - ' . ($measurement->customer->name ?? 'Customer'))
@section('page_title', 'Measurement & Style Profile')
@section('page_subtitle', 'View sizes, visual suit icons & print Tailor Work Slip')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif

    <div class="bg-[#141418] text-white rounded-2xl p-6 border border-amber-500/20 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-widest text-amber-400">{{ $measurement->is_default ? 'Default Profile' : 'Measurement Profile' }}</span>
            <h2 class="text-2xl font-bold mt-0.5">{{ $measurement->name ?? 'Standard Measurements' }}</h2>
            <p class="text-sm text-gray-300 mt-1">Customer: <strong class="text-amber-300">{{ $measurement->customer->name ?? 'N/A' }}</strong> ({{ $measurement->customer->phone ?? '' }})</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('measurements.print', $measurement) }}" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-bold text-xs shadow">
                <i class="fas fa-print mr-1.5"></i> Print Tailor Slip (Sizes &amp; Icons)
            </a>
            <a href="{{ route('orders.create', ['customer_id' => $measurement->customer_id, 'measurement_id' => $measurement->id]) }}" class="px-4 py-2.5 rounded-xl bg-emerald-500 text-white text-xs font-bold hover:bg-emerald-600">
                <i class="fas fa-copy mr-1"></i> Copy to New Order
            </a>
            <a href="{{ route('measurements.edit', $measurement) }}" class="px-4 py-2.5 rounded-xl bg-white/10 text-amber-300 text-xs font-semibold hover:bg-white/20">
                <i class="fas fa-edit mr-1"></i> Edit
            </a>
        </div>
    </div>

    <!-- Visual Suit Style Icons -->
    @if(!empty($measurement->style_options))
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
        <h3 class="text-sm font-bold uppercase tracking-wider text-gray-800 mb-4 flex items-center gap-2">
            <i class="fas fa-vest text-amber-600"></i> Selected Visual Suit Style
        </h3>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            @foreach($measurement->style_options as $k => $v)
                @if($v)
                <div class="p-4 rounded-xl bg-[#141418] text-white border border-amber-500/30 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-amber-500/20 text-amber-400 flex items-center justify-center shrink-0">
                        <i class="fas fa-cut"></i>
                    </div>
                    <div>
                        <p class="text-[10px] uppercase tracking-wider text-gray-400">{{ str_replace('_', ' ', $k) }}</p>
                        <p class="font-bold text-amber-300 text-sm">{{ is_array($v) ? implode(', ', $v) : $v }}</p>
                    </div>
                </div>
                @endif
            @endforeach
        </div>
    </div>
    @endif

    <!-- Measurements Grid -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-6">
        <div>
            <h3 class="text-sm font-bold uppercase tracking-wider text-gray-800 mb-3"><i class="fas fa-shirt text-amber-600 mr-1.5"></i> Upper Body (Inches)</h3>
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                @foreach([
                    'Length' => $measurement->length,
                    'Chest' => $measurement->chest,
                    'Waist' => $measurement->waist,
                    'Shoulder' => $measurement->shoulders,
                    'Sleeve' => $measurement->sleeves,
                    'Collar' => $measurement->collar,
                    'Neck' => $measurement->neck,
                    'Armhole' => $measurement->armhole,
                    'Bicep' => $measurement->bicep,
                    'Wrist' => $measurement->wrist,
                ] as $lbl => $val)
                <div class="p-3 rounded-xl bg-[#f8f8fa] text-center border border-gray-100">
                    <p class="text-xs text-gray-500">{{ $lbl }}</p>
                    <p class="text-lg font-bold text-gray-900">{{ $val ?? '-' }}"</p>
                </div>
                @endforeach
            </div>
        </div>

        <div>
            <h3 class="text-sm font-bold uppercase tracking-wider text-gray-800 mb-3"><i class="fas fa-socks text-amber-600 mr-1.5"></i> Lower Body (Inches)</h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach([
                    'Shalwar Length' => $measurement->shalwar_length,
                    'Bottom' => $measurement->bottom,
                    'Pant Length' => $measurement->pant_length,
                    'Hip' => $measurement->hip,
                    'Inseam' => $measurement->inseam,
                    'Outseam' => $measurement->outseam,
                    'Thigh' => $measurement->thigh,
                    'Knee' => $measurement->knee,
                ] as $lbl => $val)
                <div class="p-3 rounded-xl bg-[#f8f8fa] text-center border border-gray-100">
                    <p class="text-xs text-gray-500">{{ $lbl }}</p>
                    <p class="text-lg font-bold text-gray-900">{{ $val ?? '-' }}"</p>
                </div>
                @endforeach
            </div>
        </div>

        @if($measurement->fabric_preference || $measurement->notes)
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200/70 text-sm text-amber-900 space-y-1">
            @if($measurement->fabric_preference)<p><strong>Fabric Preference:</strong> {{ $measurement->fabric_preference }}</p>@endif
            @if($measurement->notes)<p><strong>Notes:</strong> {{ $measurement->notes }}</p>@endif
        </div>
        @endif
    </div>

</div>
@endsection
