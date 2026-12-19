@extends('layouts.master')

@section('title', 'Add Measurements - ' . ($activeBranch->name ?? 'Bespoke Tailor'))
@section('page_title', 'Body Measurements & Visual Order Slip')
@section('page_subtitle', 'Record customer sizes, garment diagram & visual style options')

@section('content')
@if($errors->any())
    <div class="mb-4 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
        <div class="font-bold mb-1">Please fix these measurements:</div>
        <ul class="list-disc ml-5">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="max-w-6xl mx-auto">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">

        <div class="px-6 py-4 bg-[#141418] text-white border-b-2 border-amber-500 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-500 text-[#141418] flex items-center justify-center">
                    <i class="fas fa-cut text-lg"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-amber-400">{{ $activeBranch->name ?? 'Bespoke Tailor' }} — Measurement &amp; Style Form</h2>
                    <p class="text-xs text-gray-300">Saves clean sizes in list &amp; prints A4 Half-Page Tailor Slip</p>
                </div>
            </div>
            <a href="{{ route('measurements.index') }}" class="text-xs text-amber-400 hover:underline">Back to List</a>
        </div>

        <form action="{{ route('measurements.store') }}" method="POST" class="p-6 space-y-6 bg-[#f8f8fa]">
            @csrf

            @if(session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
                    <i class="fas fa-check-circle text-emerald-600"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- Customer Information -->
            <div class="p-5 rounded-2xl bg-white border border-gray-200 grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <div class="md:col-span-2 space-y-2">
                    <label class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#141418] text-amber-400 text-xs font-bold">
                        <i class="fas fa-user"></i> Customer Information *
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <div class="relative">
                            <i class="fas fa-search absolute left-3 top-3 text-gray-400 text-xs"></i>
                            <input type="text" id="customerSearchInput" placeholder="Search customer name / phone..."
                                class="w-full pl-8 pr-3 py-2 border border-gray-200 rounded-xl text-sm">
                        </div>
                        <select name="customer_id" id="customerSelect" required class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm">
                            <option value="">-- Select Customer --</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" data-search="{{ strtolower($customer->name . ' ' . $customer->phone . ' ' . $customer->whatsapp_number) }}" {{ old('customer_id', request()->customer_id) == $customer->id ? 'selected' : '' }}>
                                    {{ $customer->name }} — {{ $customer->phone ?? 'No phone' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @error('customer_id')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Profile Name</label>
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Classic Shirt / Suit" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                </div>
            </div>

            <!-- Measurement Details (Inches) with Front/Back Garment Diagram -->
            <div class="p-5 rounded-2xl bg-white border border-gray-200">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#141418] text-amber-400 text-xs font-bold mb-4">
                    <i class="fas fa-ruler-combined"></i> Measurement Details (Inches)
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                    <!-- Front & Back Diagram -->
                    <div class="lg:col-span-5 bg-[#f8f8fa] rounded-2xl p-4 border border-gray-100 flex items-center justify-around gap-3">
                        <div class="text-center">
                            <svg viewBox="0 0 120 140" class="w-32 h-36 mx-auto" fill="none">
                                <path d="M40 16 L18 30 L24 58 L36 50 L36 124 L84 124 L84 50 L96 58 L102 30 L80 16 L68 24 L52 24 Z" fill="#dbeafe" stroke="#1e3a8a" stroke-width="2"/>
                                <line x1="36" y1="54" x2="84" y2="54" stroke="#b45309" stroke-width="1.5" stroke-dasharray="3 2"/>
                                <text x="60" y="51" font-size="8" text-anchor="middle" fill="#b45309" font-weight="bold">Chest</text>
                                <line x1="36" y1="86" x2="84" y2="86" stroke="#b45309" stroke-width="1.5" stroke-dasharray="3 2"/>
                                <text x="60" y="83" font-size="8" text-anchor="middle" fill="#b45309" font-weight="bold">Waist</text>
                                <line x1="12" y1="26" x2="12" y2="124" stroke="#1e3a8a" stroke-width="1.5"/>
                                <text x="10" y="75" font-size="8" fill="#1e3a8a" transform="rotate(-90 10 75)" text-anchor="middle" font-weight="bold">Length</text>
                            </svg>
                            <span class="text-[10px] font-bold uppercase text-gray-500">Front</span>
                        </div>
                        <div class="text-center">
                            <svg viewBox="0 0 120 140" class="w-32 h-36 mx-auto" fill="none">
                                <path d="M40 16 L18 30 L24 58 L36 50 L36 124 L84 124 L84 50 L96 58 L102 30 L80 16 Z" fill="#e0e7ff" stroke="#1e3a8a" stroke-width="2"/>
                                <line x1="28" y1="26" x2="92" y2="26" stroke="#b45309" stroke-width="1.5" stroke-dasharray="3 2"/>
                                <text x="60" y="23" font-size="8" text-anchor="middle" fill="#b45309" font-weight="bold">Shoulder</text>
                            </svg>
                            <span class="text-[10px] font-bold uppercase text-gray-500">Back</span>
                        </div>
                    </div>

                    <!-- Size Inputs with Icons -->
                    <div class="lg:col-span-7 grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
                        @foreach([
                            ['name' => 'chest', 'label' => 'Chest', 'icon' => 'fa-expand-arrows-alt'],
                            ['name' => 'waist', 'label' => 'Waist', 'icon' => 'fa-circle-notch'],
                            ['name' => 'shoulders', 'label' => 'Shoulder', 'icon' => 'fa-arrows-alt-h'],
                            ['name' => 'sleeves', 'label' => 'Sleeve', 'icon' => 'fa-hand-paper'],
                            ['name' => 'length', 'label' => 'Length', 'icon' => 'fa-arrows-alt-v'],
                            ['name' => 'neck', 'label' => 'Neck', 'icon' => 'fa-dot-circle'],
                            ['name' => 'collar', 'label' => 'Collar', 'icon' => 'fa-user-tie'],
                            ['name' => 'shalwar_length', 'label' => 'Shalwar', 'icon' => 'fa-ruler-vertical'],
                            ['name' => 'bottom', 'label' => 'Bottom', 'icon' => 'fa-compress-alt'],
                            ['name' => 'hip', 'label' => 'Hip', 'icon' => 'fa-expand'],
                        ] as $f)
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">
                                <i class="fas {{ $f['icon'] }} text-amber-600 mr-1"></i> {{ $f['label'] }}
                            </label>
                            <input type="number" step="0.1" name="{{ $f['name'] }}" value="{{ old($f['name']) }}" placeholder="0.0"
                                class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:border-amber-500">
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Visual Garment, Style, Color, Collar, Cuff, Pocket, Buttons, Fabric -->
            @include('measurements.partials.visual-slip-builder')

            <!-- Special Instructions & Submit -->
            <div class="p-5 rounded-2xl bg-white border border-gray-200 space-y-4">
                <div>
                    <label class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#141418] text-amber-400 text-xs font-bold mb-2">
                        <i class="fas fa-pen"></i> Special Instructions
                    </label>
                    <textarea name="notes" rows="2" placeholder="Any special stitching or fitting notes..." class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">{{ old('notes') }}</textarea>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-4 pt-3 border-t border-gray-100">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                        <input type="checkbox" name="is_default" value="1" class="rounded border-gray-300 text-amber-600">
                        <span>Set as default measurement</span>
                    </label>

                    <div class="flex flex-wrap gap-3">
                        <button type="submit" class="px-5 py-2.5 bg-white border border-gray-300 text-gray-800 font-bold rounded-xl text-sm hover:bg-gray-50 transition">
                            <i class="fas fa-save mr-1.5"></i> Save Measurements
                        </button>
                        <button type="submit" name="save_and_print" value="1" class="px-6 py-2.5 bg-[#141418] text-amber-400 font-bold rounded-xl text-sm hover:bg-gray-900 transition shadow">
                            <i class="fas fa-print mr-1.5"></i> Save &amp; Print A4 Half-Page Slip
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    document.getElementById('customerSearchInput')?.addEventListener('input', function() {
        const q = this.value.toLowerCase().trim();
        const select = document.getElementById('customerSelect');
        if (!select) return;
        Array.from(select.options).forEach((opt, idx) => {
            if (idx === 0) return;
            const hay = opt.dataset.search || opt.textContent.toLowerCase();
            opt.style.display = hay.includes(q) ? '' : 'none';
        });
    });
</script>
@endsection
