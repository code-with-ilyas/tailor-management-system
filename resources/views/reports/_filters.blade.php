{{-- Report filters: auto-submit on change, no Filter/Apply buttons. --}}
<form method="GET" action="{{ $action }}" data-auto-submit class="no-print bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
    <div class="flex flex-wrap gap-3 items-end">
        @if($showDates ?? true)
        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">Start Date</label>
            <input type="date" name="start_date" value="{{ $startDate ?? '' }}" class="border border-gray-200 rounded-xl px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">End Date</label>
            <input type="date" name="end_date" value="{{ $endDate ?? '' }}" class="border border-gray-200 rounded-xl px-3 py-2 text-sm">
        </div>
        @endif
        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">Branch</label>
            <select name="branch_id" class="border border-gray-200 rounded-xl px-3 py-2 text-sm">
                <option value="">All Branches</option>
                @foreach($branches ?? [] as $b)
                    <option value="{{ $b->id }}" {{ ($branch?->id ?? '') == $b->id ? 'selected' : '' }}>{{ $b->name }}{{ $b->is_main ? ' (Main)' : '' }}</option>
                @endforeach
            </select>
        </div>
        @if($showSearch ?? false)
        <div class="flex-1 min-w-[200px]">
            <label class="block text-xs font-semibold text-gray-600 mb-1">Search</label>
            <input type="search" name="search" value="{{ $search ?? '' }}" placeholder="Customer name or phone..." autocomplete="off" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm">
        </div>
        @endif
        @if($showLowStock ?? false)
        <label class="inline-flex items-center gap-2 px-3 py-2 border border-gray-200 rounded-xl text-xs font-semibold text-gray-700">
            <input type="checkbox" name="low_stock" value="1" {{ request('low_stock') ? 'checked' : '' }} class="rounded border-gray-300 text-amber-600"> Low stock only
        </label>
        @endif
        <div class="flex gap-2 ml-auto">
            @if($exportRoute ?? false)
            <a href="{{ route($exportRoute, request()->query()) }}" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-xl text-sm font-semibold"><i class="fas fa-download mr-1"></i> CSV</a>
            @endif
            <button type="button" onclick="window.print()" class="bg-[#141418] text-amber-400 px-4 py-2 rounded-xl text-sm font-semibold"><i class="fas fa-print mr-1"></i> Print</button>
            <a href="{{ $action }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-xl text-sm font-semibold">Reset</a>
        </div>
    </div>
</form>
<style>
@media print {
    aside, header, nav, .no-print { display: none !important; }
    body { background: #fff !important; }
    main { margin: 0 !important; padding: 0 !important; }
}
</style>
