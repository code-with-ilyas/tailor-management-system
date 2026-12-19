<div class="grid grid-cols-2 gap-3">
    <div class="col-span-2">
        <label class="block text-xs font-semibold text-gray-500 mb-1">Plan Name</label>
        <input type="text" name="name" value="{{ old('name', $plan?->name) }}" required class="w-full rounded-lg border-gray-300 text-sm">
    </div>
    <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">Price (Rs)</label>
        <input type="number" name="price" step="0.01" min="0" value="{{ old('price', $plan?->price ?? 0) }}" class="w-full rounded-lg border-gray-300 text-sm">
    </div>
    <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">Billing Days</label>
        <input type="number" name="billing_days" min="1" max="366" value="{{ old('billing_days', $plan?->billing_days ?? 30) }}" class="w-full rounded-lg border-gray-300 text-sm">
    </div>
    <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">Branch Limit (blank = unlimited)</label>
        <input type="number" name="branch_limit" min="1" value="{{ old('branch_limit', $plan?->branch_limit) }}" class="w-full rounded-lg border-gray-300 text-sm">
    </div>
    <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">User Limit (blank = unlimited)</label>
        <input type="number" name="user_limit" min="1" value="{{ old('user_limit', $plan?->user_limit) }}" class="w-full rounded-lg border-gray-300 text-sm">
    </div>
    <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">Orders / Month (blank = unlimited)</label>
        <input type="number" name="monthly_order_limit" min="1" value="{{ old('monthly_order_limit', $plan?->monthly_order_limit) }}" class="w-full rounded-lg border-gray-300 text-sm">
    </div>
</div>
<div>
    <label class="block text-xs font-semibold text-gray-500 mb-2">Included Features</label>
    <div class="grid grid-cols-2 gap-1.5">
        @foreach(\App\Models\Plan::FEATURES as $key => $label)
            <label class="flex items-center gap-2 text-xs text-gray-700">
                <input type="checkbox" name="features[{{ $key }}]" value="1" {{ ($plan ? $plan->hasFeature($key) : true) ? 'checked' : '' }} class="rounded border-gray-300">
                {{ $label }}
            </label>
        @endforeach
    </div>
</div>
<label class="flex items-center gap-2 text-xs text-gray-700">
    <input type="checkbox" name="is_active" value="1" {{ ($plan?->is_active ?? true) ? 'checked' : '' }} class="rounded border-gray-300"> Active
</label>
