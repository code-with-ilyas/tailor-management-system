@extends('layouts.master')

@section('title', 'Create Order - Tailor Management System')
@section('page_title', 'Create New Order')
@section('page_subtitle', 'Create a new customer order')

@section('content')

<div class="max-w-5xl mx-auto">
    
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        
        <!-- Form Header -->
        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-white">
            <div class="flex items-center gap-2">
                <i class="fas fa-shopping-cart text-blue-500 text-xl"></i>
                <h2 class="text-lg font-semibold text-gray-800">Order Information</h2>
            </div>
        </div>
        
        <!-- Form Body -->
        <div class="p-6">
            @if($selectedMeasurement ?? false)
            <div class="mb-5 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm">
                <strong>Copied from measurement:</strong> {{ $selectedMeasurement->name ?? 'Standard Measurements' }} for {{ $selectedCustomer?->name }}. Customer, measurement and saved style options are prefilled.
            </div>
            @endif
            <form action="{{ route('orders.store') }}" method="POST" id="orderForm">
                @csrf
                {!! \App\Support\FormToken::field('order-create') !!}
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    
                    <!-- Customer Selection -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-user mr-1 text-gray-400"></i> Customer <span class="text-red-500">*</span>
                        </label>
                        <select name="customer_id" id="customer_id" 
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 @error('customer_id') border-red-500 @enderror"
                                required>
                            <option value="">-- Select Customer --</option>
                            @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" {{ old('customer_id', $selectedCustomer?->id ?? request()->customer_id) == $customer->id ? 'selected' : '' }}>
                                {{ $customer->name }} - {{ $customer->phone ?? 'No phone' }}
                            </option>
                            @endforeach
                        </select>
                        @error('customer_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- Measurements -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-ruler-combined mr-1 text-gray-400"></i> Measurements
                        </label>
                        <select name="measurement_id" id="measurement_id" 
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                            <option value="">-- Select Measurements --</option>
                            @foreach($customerMeasurements ?? [] as $measurementOption)
                            <option value="{{ $measurementOption->id }}" {{ old('measurement_id', $selectedMeasurement?->id) == $measurementOption->id ? 'selected' : '' }}>
                                {{ $measurementOption->is_default ? '★ ' : '' }}{{ $measurementOption->name ?? 'Standard' }} (L:{{ $measurementOption->length ?? '-' }} C:{{ $measurementOption->chest ?? '-' }} W:{{ $measurementOption->waist ?? '-' }})
                            </option>
                            @endforeach
                        </select>
                        <p class="text-xs text-gray-500 mt-1">Optional - Can be added later</p>
                    </div>
                    
                    <!-- Order Date -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-calendar-alt mr-1 text-gray-400"></i> Order Date <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="order_date" value="{{ old('order_date', date('Y-m-d')) }}" 
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 @error('order_date') border-red-500 @enderror"
                               required>
                        @error('order_date')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <!-- Delivery Date -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-truck mr-1 text-gray-400"></i> Expected Delivery Date
                        </label>
                        <input type="date" name="delivery_date" value="{{ old('delivery_date') }}" 
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    </div>
                    
                    <!-- Payment Method -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-credit-card mr-1 text-gray-400"></i> Payment Method
                        </label>
                        <select name="payment_method" 
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                            <option value="cash" {{ old('payment_method') == 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="card" {{ old('payment_method') == 'card' ? 'selected' : '' }}>Card</option>
                            <option value="online" {{ old('payment_method') == 'online' ? 'selected' : '' }}>Online</option>
                        </select>
                    </div>
                    
                    <!-- Paid Amount -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-money-bill-wave mr-1 text-gray-400"></i> Paid Amount (Rs)
                        </label>
                        <input type="number" name="paid_amount" step="0.01" value="{{ old('paid_amount', 0) }}" 
                               id="paid_amount"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    </div>
                    
                    <!-- Delivery Address (Full Width) -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-map-marker-alt mr-1 text-gray-400"></i> Delivery Address
                        </label>
                        <textarea name="delivery_address" rows="2" 
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">{{ old('delivery_address') }}</textarea>
                        <p class="text-xs text-gray-500 mt-1">Leave empty to use customer's saved address</p>
                    </div>
                    
                </div>
                
                <!-- Order Items Section -->
                <div class="mt-8">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                            <i class="fas fa-boxes text-green-500"></i>
                            Order Items
                        </h3>
                        <button type="button" id="add-item-btn" 
                                class="bg-green-600 hover:bg-green-700 text-white px-3 py-1.5 rounded-lg text-sm transition">
                            <i class="fas fa-plus mr-1"></i> Add Item
                        </button>
                    </div>
                    
                    <div id="items-container" class="space-y-3">
                        <div class="item-row grid grid-cols-12 gap-3 items-end">
                            <div class="col-span-5">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Design</label>
                                <select name="items[0][design_id]" class="design-select w-full border rounded-lg px-3 py-2" required>
                                    <option value="">Select Design</option>
                                    @foreach($designs as $design)
                                    <option value="{{ $design->id }}" data-price="{{ $design->price }}">
                                        {{ $design->name }} - {{ \App\Support\Money::format($design->price) }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-3">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Quantity</label>
                                <input type="number" name="items[0][quantity]" value="1" min="1" 
                                       class="item-qty w-full border rounded-lg px-3 py-2" required>
                            </div>
                            <div class="col-span-3">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Unit Price</label>
                                <input type="number" name="items[0][unit_price]" step="0.01" 
                                       class="item-price w-full border rounded-lg px-3 py-2 bg-gray-50" readonly>
                            </div>
                            <div class="col-span-1">
                                <button type="button" class="remove-item text-red-600 hover:text-red-800">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                            <div class="col-span-7">
                                <label class="block text-xs font-medium text-gray-500 mb-1">Fabric / Material (optional — stock cuts at Cutting stage)</label>
                                <select name="items[0][inventory_item_id]" class="w-full border rounded-lg px-3 py-2 text-sm">
                                    <option value="">No fabric deduction</option>
                                    @foreach($inventoryItems ?? [] as $inv)
                                        <option value="{{ $inv->id }}">{{ $inv->name }} ({{ $inv->quantity }} {{ $inv->unit }} available)</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-5">
                                <label class="block text-xs font-medium text-gray-500 mb-1">Fabric Qty per Suit</label>
                                <input type="number" name="items[0][fabric_quantity]" step="0.01" min="0" placeholder="e.g. 2.5" class="w-full border rounded-lg px-3 py-2 text-sm">
                            </div>
                            <div class="col-span-12">
                                <label class="block text-xs font-medium text-gray-500 mb-1">Style / Customization Notes @if(!empty($measurementStyleSummary))<span class="text-amber-600">(from measurement card)</span>@endif</label>
                                <input type="text" name="items[0][customization_notes]" value="{{ old('items.0.customization_notes', $measurementStyleSummary ?? '') }}" placeholder="e.g. Collar: Ban · Cuff: Square" class="w-full border rounded-lg px-3 py-2 text-sm">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Order Summary -->
                    <div class="mt-6 p-4 bg-gray-50 rounded-lg">
                        <div class="flex justify-end">
                            <div class="w-72 space-y-2">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Subtotal:</span>
                                    <span id="subtotal" class="font-semibold">Rs 0</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Discount:</span>
                                    <input type="number" name="discount" id="discount" step="0.01" value="0" 
                                           class="w-32 text-right border rounded px-2 py-1">
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Tax:</span>
                                    <input type="number" name="tax" id="tax" step="0.01" value="0" 
                                           class="w-32 text-right border rounded px-2 py-1">
                                </div>
                                <div class="flex justify-between pt-2 border-t">
                                    <span class="text-lg font-bold text-gray-800">Total:</span>
                                    <span id="total" class="text-xl font-bold text-blue-600">Rs 0</span>
                                </div>
                                <input type="hidden" name="subtotal" id="subtotal_input">
                                <input type="hidden" name="total_amount" id="total_input">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Visual Suit Select (Interactive Style Builder) -->
                    <div class="mt-6">
                        @include('orders.partials.style-builder', ['selectedStyles' => old('style_options', $selectedStyles ?? [])])
                    </div>

                    <!-- Notes -->
                    <div class="mt-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-sticky-note mr-1 text-gray-400"></i> Order Notes
                        </label>
                        <textarea name="notes" rows="2" 
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">{{ old('notes', $prefillNotes ?? '') }}</textarea>
                    </div>
                    
                </div>
                
                <!-- Form Actions -->
                <div class="flex gap-3 pt-6 mt-6 border-t border-gray-200">
                    <button type="submit" 
                            class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg font-medium transition duration-200 flex items-center gap-2">
                        <i class="fas fa-save"></i>
                        <span>Create Order</span>
                    </button>
                    <a href="{{ route('orders.index') }}" 
                       class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2.5 rounded-lg font-medium transition duration-200 flex items-center gap-2">
                        <i class="fas fa-times"></i>
                        <span>Cancel</span>
                    </a>
                </div>
                
            </form>
        </div>
        
    </div>
    
</div>

<script>
    let itemIndex = 1;
    
    // Load measurements when customer changes
    document.getElementById('customer_id').addEventListener('change', function() {
        let customerId = this.value;
        let measurementSelect = document.getElementById('measurement_id');
        
        if (customerId) {
            // Fetch measurements for this customer
            fetch(`/api/customers/${customerId}/measurements`)
                .then(response => response.json())
                .then(data => {
                    measurementSelect.innerHTML = '<option value="">-- Select Measurements --</option>';
                    data.forEach(measurement => {
                        measurementSelect.innerHTML += `<option value="${measurement.id}">${measurement.name || 'Standard'} - ${measurement.chest}\" Chest, ${measurement.waist}\" Waist</option>`;
                    });
                })
                .catch(() => {
                    measurementSelect.innerHTML = '<option value="">-- No measurements saved --</option>';
                });
        }
    });
    
    // Auto-populate unit price when design is selected
    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('design-select')) {
            let selectedOption = e.target.options[e.target.selectedIndex];
            let price = selectedOption.getAttribute('data-price') || 0;
            let priceInput = e.target.closest('.item-row').querySelector('.item-price');
            priceInput.value = price;
            calculateTotal();
        }
    });
    
    // Calculate totals when quantity or price changes
    document.addEventListener('input', function(e) {
        if (e.target.classList.contains('item-qty') || e.target.classList.contains('item-price')) {
            calculateTotal();
        }
    });
    
    // Add new item row
    document.getElementById('add-item-btn').addEventListener('click', function() {
        let container = document.getElementById('items-container');
        let newRow = document.createElement('div');
        newRow.className = 'item-row grid grid-cols-12 gap-3 items-end';
        newRow.innerHTML = `
            <div class="col-span-5">
                <label class="block text-sm font-medium text-gray-700 mb-1">Design</label>
                <select name="items[${itemIndex}][design_id]" class="design-select w-full border rounded-lg px-3 py-2" required>
                    <option value="">Select Design</option>
                    @foreach($designs as $design)
                    <option value="{{ $design->id }}" data-price="{{ $design->price }}">
                        {{ $design->name }} - {{ \App\Support\Money::format($design->price) }}
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-3">
                <label class="block text-sm font-medium text-gray-700 mb-1">Quantity</label>
                <input type="number" name="items[${itemIndex}][quantity]" value="1" min="1" class="item-qty w-full border rounded-lg px-3 py-2" required>
            </div>
            <div class="col-span-3">
                <label class="block text-sm font-medium text-gray-700 mb-1">Unit Price</label>
                <input type="number" name="items[${itemIndex}][unit_price]" step="0.01" class="item-price w-full border rounded-lg px-3 py-2 bg-gray-50" readonly>
            </div>
            <div class="col-span-7">
                                <label class="block text-xs font-medium text-gray-500 mb-1">Fabric / Material (optional)</label>
                                <select name="items[${itemIndex}][inventory_item_id]" class="w-full border rounded-lg px-3 py-2 text-sm">
                                    <option value="">No fabric deduction</option>
                                    @foreach($inventoryItems ?? [] as $inv)
                                        <option value="{{ $inv->id }}">{{ $inv->name }} ({{ $inv->quantity }} {{ $inv->unit }} available)</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-5">
                                <label class="block text-xs font-medium text-gray-500 mb-1">Fabric Qty per Suit</label>
                                <input type="number" name="items[${itemIndex}][fabric_quantity]" step="0.01" min="0" placeholder="e.g. 2.5" class="w-full border rounded-lg px-3 py-2 text-sm">
                            </div>
                            <div class="col-span-12">
                                <label class="block text-xs font-medium text-gray-500 mb-1">Style / Customization Notes</label>
                                <input type="text" name="items[${itemIndex}][customization_notes]" placeholder="e.g. Collar: Ban · Cuff: Square" class="w-full border rounded-lg px-3 py-2 text-sm">
                            </div>
                            <div class="col-span-1">
                <button type="button" class="remove-item text-red-600 hover:text-red-800">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </div>
        `;
        container.appendChild(newRow);
        itemIndex++;
    });
    
    // Remove item row
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-item') || e.target.closest('.remove-item')) {
            let btn = e.target.closest('.remove-item');
            let row = btn.closest('.item-row');
            if (document.querySelectorAll('.item-row').length > 1) {
                row.remove();
                calculateTotal();
            } else {
                alert('At least one item is required!');
            }
        }
    });
    
    // Calculate total
    function calculateTotal() {
        let subtotal = 0;
        document.querySelectorAll('.item-row').forEach(row => {
            let qty = parseFloat(row.querySelector('.item-qty')?.value) || 0;
            let price = parseFloat(row.querySelector('.item-price')?.value) || 0;
            subtotal += qty * price;
        });
        
        let discount = parseFloat(document.getElementById('discount')?.value) || 0;
        let tax = parseFloat(document.getElementById('tax')?.value) || 0;
        let total = subtotal - discount + tax;
        
        document.getElementById('subtotal').innerHTML = `Rs ${Math.round(subtotal).toLocaleString('en-US')}`;
        document.getElementById('total').innerHTML = `Rs ${Math.round(total).toLocaleString('en-US')}`;
        document.getElementById('subtotal_input').value = subtotal;
        document.getElementById('total_input').value = total;
        
        // Update max paid amount
        let paidAmount = document.getElementById('paid_amount');
        if (paidAmount) {
            paidAmount.max = total;
        }
    }
    
    // Initial calculation
    calculateTotal();

    // One-Click Measurement History Reuse on Customer Select
    document.getElementById('customer_id')?.addEventListener('change', function() {
        const customerId = this.value;
        const select = document.getElementById('measurement_id');
        if (!select) return;
        select.innerHTML = '<option value="">-- Loading saved measurements... --</option>';

        if (!customerId) {
            select.innerHTML = '<option value="">-- Select Measurements --</option>';
            return;
        }

        fetch(`/customers/${customerId}/measurements-json`)
            .then(res => res.json())
            .then(list => {
                select.innerHTML = '<option value="">-- Select Saved Measurements --</option>';
                list.forEach(m => {
                    const label = `${m.name || 'Profile'} (L:${m.length || '-'} C:${m.chest || '-'} W:${m.waist || '-'} Sh:${m.shoulders || '-'} Sl:${m.sleeves || '-'})`;
                    const opt = document.createElement('option');
                    opt.value = m.id;
                    opt.textContent = m.is_default ? `★ ${label} [Default]` : label;
                    if (m.is_default) opt.selected = true;
                    select.appendChild(opt);
                });
            })
            .catch(() => {
                select.innerHTML = '<option value="">-- Select Measurements --</option>';
            });
    });
</script>

@endsection