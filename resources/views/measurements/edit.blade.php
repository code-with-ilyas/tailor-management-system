@extends('layouts.master')

@section('title', 'Edit Measurements - ' . ($activeBranch->name ?? 'Bespoke Tailor'))
@section('page_title', 'Edit Body Measurements & Visual Slip')
@section('page_subtitle', $measurement->customer->name ?? 'Customer')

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
            <h2 class="text-lg font-bold text-amber-400">Edit Measurement &amp; Visual Style</h2>
            <a href="{{ route('measurements.print', $measurement) }}" class="px-4 py-2 rounded-xl bg-amber-500 text-[#141418] text-xs font-bold">
                <i class="fas fa-print mr-1.5"></i> A4 Half-Page Print
            </a>
        </div>

        <form action="{{ route('measurements.update', $measurement) }}" method="POST" class="p-6 space-y-6 bg-[#f8f8fa]">
            @csrf
            @method('PUT')

            <div class="p-5 rounded-2xl bg-white border border-gray-200 grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <div class="md:col-span-2 space-y-2">
                    <label class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#141418] text-amber-400 text-xs font-bold">
                        <i class="fas fa-user"></i> Customer Information *
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <input type="text" id="customerSearchInput" placeholder="Search customer..." class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm">
                        <select name="customer_id" id="customerSelect" required class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm">
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" data-search="{{ strtolower($customer->name . ' ' . $customer->phone) }}" {{ old('customer_id', $measurement->customer_id) == $customer->id ? 'selected' : '' }}>
                                    {{ $customer->name }} — {{ $customer->phone ?? 'No phone' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Profile Name</label>
                    <input type="text" name="name" value="{{ old('name', $measurement->name) }}" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white border border-gray-200">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#141418] text-amber-400 text-xs font-bold mb-4">
                    <i class="fas fa-ruler-combined"></i> Measurement Details (Inches)
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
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
                        <input type="number" step="0.1" name="{{ $f['name'] }}" value="{{ old($f['name'], $measurement->{$f['name']}) }}"
                            class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm">
                    </div>
                    @endforeach
                </div>
            </div>

            @include('measurements.partials.visual-slip-builder', ['selectedStyles' => $measurement->style_options ?? []])

            <div class="p-5 rounded-2xl bg-white border border-gray-200 space-y-4">
                <textarea name="notes" rows="2" placeholder="Special instructions..." class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">{{ old('notes', $measurement->notes) }}</textarea>
                <div class="flex justify-between items-center">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="is_default" value="1" {{ $measurement->is_default ? 'checked' : '' }} class="rounded border-gray-300 text-amber-600">
                        <span>Set as default measurement</span>
                    </label>
                    <div class="flex flex-wrap gap-3">
                        <button type="submit" class="px-5 py-2.5 bg-white border border-gray-300 text-gray-800 font-bold rounded-xl text-sm">Save Changes</button>
                        <button type="submit" name="save_and_print" value="1" class="px-6 py-2.5 bg-[#141418] text-amber-400 font-bold rounded-xl text-sm">
                            <i class="fas fa-print mr-1.5"></i> Save &amp; Print Slip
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
        Array.from(select.options).forEach((opt) => {
            const hay = opt.dataset.search || opt.textContent.toLowerCase();
            opt.style.display = hay.includes(q) ? '' : 'none';
        });
    });
</script>
@endsection
