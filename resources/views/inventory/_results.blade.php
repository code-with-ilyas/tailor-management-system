    <!-- Inventory Items Table -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm table-wrap">
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Item &amp; Category</th>
                    <th class="px-5 py-3.5 col-med">Supplier</th>
                    <th class="px-5 py-3.5">Stock Qty</th>
                    <th class="px-5 py-3.5 col-med">Cost Price</th>
                    <th class="px-5 py-3.5">Stock In / Out</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($items as $item)
                <tr class="{{ $item->isLowStock() ? 'bg-red-50/40' : '' }}">
                    <td class="px-5 py-4">
                        <div class="font-bold text-gray-900">{{ $item->name }}</div>
                        <div class="text-xs text-gray-500 capitalize">{{ $item->category }} {{ $item->sku ? '• SKU: ' . $item->sku : '' }}</div>
                    </td>
                    <td class="px-5 py-4 text-gray-600 col-med">{{ $item->supplier->name ?? '-' }}</td>
                    <td class="px-5 py-4">
                        <span class="font-bold {{ $item->isLowStock() ? 'text-red-600' : 'text-gray-900' }}">{{ $item->quantity }} {{ $item->unit }}</span>
                        @if($item->isLowStock())
                            <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-600 text-white">LOW</span>
                        @endif
                    </td>
                    <td class="px-5 py-4 text-gray-700 col-med">{{ \App\Support\Money::format($item->cost_price) }}</td>
                    <td class="px-5 py-4">
                        <form action="{{ route('inventory.adjust', $item) }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                            @csrf
                            <select name="type" class="px-2 py-1 border border-gray-200 rounded-lg text-xs">
                                <option value="in">+ Stock In (Purchase)</option>
                                <option value="out">- Stock Out</option>
                            </select>
                            <input type="number" name="quantity" step="0.01" min="0.01" placeholder="Qty" required class="w-20 px-2 py-1 border border-gray-200 rounded-lg text-xs">
                            <input type="number" name="unit_cost" step="0.01" min="0" placeholder="Unit cost" class="w-24 px-2 py-1 border border-gray-200 rounded-lg text-xs">
                            <select name="supplier_id" class="px-2 py-1 border border-gray-200 rounded-lg text-xs">
                                <option value="">Supplier…</option>
                                @foreach($suppliers as $sup)<option value="{{ $sup->id }}" {{ $item->supplier_id === $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>@endforeach
                            </select>
                            <button type="submit" class="px-3 py-1 bg-[#141418] text-amber-400 rounded-lg text-xs font-semibold">Apply</button>
                        </form>
                        <details class="mt-2">
                            <summary class="text-[11px] font-semibold text-amber-700 cursor-pointer">Edit item</summary>
                            <form action="{{ route('inventory.items.update', $item) }}" method="POST" class="mt-2 grid grid-cols-2 gap-2 p-3 bg-gray-50 rounded-xl border border-gray-200">
                                @csrf @method('PUT')
                                <input type="text" name="name" value="{{ $item->name }}" required class="px-2 py-1.5 border rounded-lg text-xs">
                                <input type="text" name="category" value="{{ $item->category }}" required class="px-2 py-1.5 border rounded-lg text-xs">
                                <input type="text" name="unit" value="{{ $item->unit }}" required class="px-2 py-1.5 border rounded-lg text-xs">
                                <input type="number" name="min_stock_alert" step="0.01" min="0" value="{{ $item->min_stock_alert }}" required class="px-2 py-1.5 border rounded-lg text-xs">
                                <input type="number" name="cost_price" step="0.01" min="0" value="{{ $item->cost_price }}" required class="px-2 py-1.5 border rounded-lg text-xs">
                                <input type="number" name="sale_price" step="0.01" min="0" value="{{ $item->sale_price }}" class="px-2 py-1.5 border rounded-lg text-xs">
                                <button class="col-span-2 px-3 py-1.5 bg-[#141418] text-amber-400 rounded-lg text-xs font-semibold">Save Item</button>
                            </form>
                            <form action="{{ route('inventory.items.destroy', $item) }}" method="POST" class="mt-2" onsubmit="return confirm('Delete this item?')">
                                @csrf @method('DELETE')
                                <button class="px-3 py-1.5 bg-red-50 text-red-600 rounded-lg text-xs font-semibold">Delete Item</button>
                            </form>
                        </details>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-gray-500">No inventory items added yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $items->links() }}</div>
