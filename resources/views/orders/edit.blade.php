@extends('layouts.master')

@section('title', 'Edit Order - Tailor Management System')
@section('page_title', 'Edit Order')
@section('page_subtitle', 'Update order #{{ $order->order_number }}')

@section('content')

<div class="max-w-5xl mx-auto">
    
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        
        <!-- Form Header -->
        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-white">
            <div class="flex items-center gap-2">
                <i class="fas fa-edit text-yellow-500 text-xl"></i>
                <h2 class="text-lg font-semibold text-gray-800">Edit Order</h2>
                <span class="px-2 py-0.5 text-xs rounded-full bg-gray-200 text-gray-700">
                    {{ $order->order_number }}
                </span>
            </div>
        </div>
        
        <!-- Form Body -->
        <div class="p-6">
            <form action="{{ route('orders.update', $order) }}" method="POST" id="orderForm">
                @csrf
                @method('PUT')
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    
                    <!-- Customer (Read-only) -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Customer</label>
                        <input type="text" value="{{ $order->customer->name }}" 
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50" readonly disabled>
                        <input type="hidden" name="customer_id" value="{{ $order->customer_id }}">
                    </div>
                    
                    <!-- Measurements -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Measurements</label>
                        <select name="measurement_id" id="measurement_id" 
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                            <option value="">-- Select Measurements --</option>
                            @foreach($order->customer->measurements as $measurement)
                            <option value="{{ $measurement->id }}" {{ $order->measurement_id == $measurement->id ? 'selected' : '' }}>
                                {{ $measurement->name ?? 'Standard' }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    
                    <!-- Order Date -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Order Date</label>
                        <input type="date" name="order_date" value="{{ $order->order_date->format('Y-m-d') }}" 
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                    
                    <!-- Delivery Date -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Expected Delivery Date</label>
                        <input type="date" name="delivery_date" value="{{ $order->delivery_date ? $order->delivery_date->format('Y-m-d') : '' }}" 
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                    
                    <!-- Payment Method -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Payment Method</label>
                        <select name="payment_method" 
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500">
                            <option value="cash" {{ $order->payment_method == 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="card" {{ $order->payment_method == 'card' ? 'selected' : '' }}>Card</option>
                            <option value="online" {{ $order->payment_method == 'online' ? 'selected' : '' }}>Online</option>
                        </select>
                    </div>
                    
                    <!-- Delivery Address -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Delivery Address</label>
                        <textarea name="delivery_address" rows="2" 
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500">{{ $order->delivery_address }}</textarea>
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
                        @foreach($order->items as $index => $item)
                        <div class="item-row grid grid-cols-12 gap-3 items-end">
                            <div class="col-span-5">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Design</label>
                                <select name="items[{{ $index }}][design_id]" class="design-select w-full border rounded-lg px-3 py-2" required>
                                    <option value="">Select Design</option>
                                    @foreach($designs as $design)
                                    <option value="{{ $design->id }}" data-price="{{ $design->price }}" {{ $item->design_id == $design->id ? 'selected' : '' }}>
                                        {{ $design->name }} - {{ \App\Support\Money::format($design->price) }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-3">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Quantity</label>
                                <input type="number" name="items[{{ $index }}][quantity]" value="{{ $item->quantity }}" min="1" 
                                       class="item-qty w-full border rounded-lg px-3 py-2" required>
                            </div>
                            <div class="col-span-3">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Unit Price</label>
                                <input type="number" name="items[{{ $index }}][unit_price]" step="0.01" value="{{ $item->unit_price }}" 
                                       class="item-price w-full border rounded-lg px-3 py-2 bg-gray-50" readonly>
                            </div>
                            <div class="col-span-1">
                                <button type="button" class="remove-item text-red-600 hover:text-red-800">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                            <div class="col-span-7">
                                <label class="block text-xs font-medium text-gray-500 mb-1">Fabric / Material (optional — stock cuts at Cutting stage)</label>
                                <select name="items[{{ $index }}][inventory_item_id]" class="w-full border rounded-lg px-3 py-2 text-sm">
                                    <option value="">No fabric deduction</option>
                                    @foreach($inventoryItems ?? [] as $inv)
                                        <option value="{{ $inv->id }}" {{ $item->inventory_item_id == $inv->id ? 'selected' : '' }}>{{ $inv->name }} ({{ $inv->quantity }} {{ $inv->unit }} available)</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-5">
                                <label class="block text-xs font-medium text-gray-500 mb-1">Fabric Qty per Suit</label>
                                <input type="number" name="items[{{ $index }}][fabric_quantity]" value="{{ $item->fabric_quantity }}" step="0.01" min="0" placeholder="e.g. 2.5" class="w-full border rounded-lg px-3 py-2 text-sm">
                            </div>
                        </div>
                        @endforeach
                    </div>
                    
                    <!-- Order Summary -->
                    <div class="mt-6 p-4 bg-gray-50 rounded-lg">
                        <div class="flex justify-end">
                            <div class="w-72 space-y-2">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Subtotal:</span>
                                    <span id="subtotal" class="font-semibold">{{ \App\Support\Money::format($order->subtotal) }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Discount:</span>
                                    <input type="number" name="discount" id="discount" step="0.01" value="{{ $order->discount }}" 
                                           class="w-32 text-right border rounded px-2 py-1">
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Tax:</span>
                                    <input type="number" name="tax" id="tax" step="0.01" value="{{ $order->tax }}" 
                                           class="w-32 text-right border rounded px-2 py-1">
                                </div>
                                <div class="flex justify-between pt-2 border-t">
                                    <span class="text-lg font-bold text-gray-800">Total:</span>
                                    <span id="total" class="text-xl font-bold text-blue-600">{{ \App\Support\Money::format($order->total_amount) }}</span>
                                </div>
                                <input type="hidden" name="subtotal" id="subtotal_input" value="{{ $order->subtotal }}">
                                <input type="hidden" name="total_amount" id="total_input" value="{{ $order->total_amount }}">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Notes -->
                    <div class="mt-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Order Notes</label>
                        <textarea name="notes" rows="2" 
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500">{{ $order->notes }}</textarea>
                    </div>
                    
                </div>
                
                <!-- Form Actions -->
                <div class="flex gap-3 pt-6 mt-6 border-t border-gray-200">
                    <button type="submit" 
                            class="bg-yellow-600 hover:bg-yellow-700 text-white px-6 py-2.5 rounded-lg font-medium transition duration-200 flex items-center gap-2">
                        <i class="fas fa-save"></i>
                        <span>Update Order</span>
                    </button>
                    <a href="{{ route('orders.show', $order) }}" 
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
    let itemIndex = {{ $order->items->count() }};
    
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
    
    // Calculate totals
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
    }
    
    // Event listeners for discount and tax
    document.getElementById('discount')?.addEventListener('input', calculateTotal);
    document.getElementById('tax')?.addEventListener('input', calculateTotal);
    
    // Initial calculation for any dynamic elements
    calculateTotal();
</script>

@endsection