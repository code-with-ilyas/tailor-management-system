@extends('layouts.master')

@section('title', 'Order Details - Tailor Management System')
@section('page_title', 'Order Details')


@section('content')

<div class="space-y-6">
    
    <!-- Order Header Card -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-white">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-16 h-16 rounded-xl bg-gradient-to-r from-blue-500 to-indigo-600 flex items-center justify-center">
                        <i class="fas fa-shopping-cart text-3xl text-white/80"></i>
                    </div>
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">{{ $order->order_number }}</h2>
                        <p class="text-sm text-gray-500">Ordered on {{ $order->order_date->format('d M Y') }} · Tracking ID: <span class="font-semibold text-gray-700">{{ $order->tracking_code }}</span></p>
                    </div>
                </div>
                <div>
                    <span class="px-3 py-1 rounded-full text-sm font-medium {{ $order->status_badge }}">
                        {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                    </span>
                </div>
            </div>
        </div>
        
        <!-- Order Information -->
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <div class="bg-gray-50 rounded-lg p-4">
                    <p class="text-xs text-gray-500 uppercase">Customer</p>
                    <p class="font-semibold text-gray-800">{{ $order->customer->name }}</p>
                    <p class="text-sm text-gray-500">{{ $order->customer->phone ?? 'No phone' }}</p>
                </div>
                <div class="bg-gray-50 rounded-lg p-4">
                    <p class="text-xs text-gray-500 uppercase">Measurements</p>
                    @if($order->measurement)
                        <p class="font-semibold text-gray-800">{{ $order->measurement->name ?? 'Standard' }}</p>
                        <a href="{{ route('measurements.show', $order->measurement) }}" class="text-xs text-blue-600">View Details</a>
                    @else
                        <p class="text-gray-500">No measurements linked</p>
                    @endif
                </div>
                <div class="bg-gray-50 rounded-lg p-4">
                    <p class="text-xs text-gray-500 uppercase">Delivery Date</p>
                    <p class="font-semibold text-gray-800">{{ $order->delivery_date ? $order->delivery_date->format('d M Y') : 'Not set' }}</p>
                </div>
                <div class="bg-gray-50 rounded-lg p-4">
                    <p class="text-xs text-gray-500 uppercase">Payment Method</p>
                    <p class="font-semibold text-gray-800">{{ ucfirst($order->payment_method) }}</p>
                </div>
            </div>
            
            <!-- Delivery Address -->
            @if($order->delivery_address)
            <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                <p class="text-xs text-gray-500 uppercase">Delivery Address</p>
                <p class="font-semibold text-gray-800">{{ $order->delivery_address }}</p>
            </div>
            @endif
            
            <!-- Order Items Table -->
            <h3 class="text-lg font-semibold text-gray-800 mb-3 flex items-center gap-2">
                <i class="fas fa-boxes text-green-500"></i>
                Order Items
            </h3>
            <div class="table-wrap mb-6">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500">Design</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 col-med">Category</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500">Quantity</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 col-med">Unit Price</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($order->items as $item)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-tshirt text-blue-500"></i>
                                    <span class="font-medium">{{ $item->design_name }}</span>
                                </div>
                                @if($item->customization_notes)
                                <p class="text-xs text-gray-500 mt-1">Note: {{ $item->customization_notes }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600 col-med">{{ ucfirst($item->category) }}</td>
                            <td class="px-4 py-3 text-right">{{ $item->quantity }}</td>
                            <td class="px-4 py-3 text-right col-med">{{ \App\Support\Money::format($item->unit_price) }}</td>
                            <td class="px-4 py-3 text-right font-semibold">{{ \App\Support\Money::format($item->total) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td colspan="4" class="px-4 py-3 text-right font-bold">Subtotal:</td>
                            <td class="px-4 py-3 text-right">{{ \App\Support\Money::format($order->subtotal) }}</td>
                        </tr>
                        @if($order->discount > 0)
                        <tr>
                            <td colspan="4" class="px-4 py-3 text-right font-bold text-green-600">Discount:</td>
                            <td class="px-4 py-3 text-right text-green-600">- {{ \App\Support\Money::format($order->discount) }}</td>
                        </tr>
                        @endif
                        @if($order->tax > 0)
                        <tr>
                            <td colspan="4" class="px-4 py-3 text-right font-bold">Tax:</td>
                            <td class="px-4 py-3 text-right">+ {{ \App\Support\Money::format($order->tax) }}</td>
                        </tr>
                        @endif
                        <tr class="border-t-2">
                            <td colspan="4" class="px-4 py-3 text-right font-bold text-lg">Total:</td>
                            <td class="px-4 py-3 text-right font-bold text-lg text-blue-600">{{ \App\Support\Money::format($order->total_amount) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <!-- Payment Summary -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-blue-50 rounded-lg p-4 text-center">
                    <p class="text-sm text-gray-500">Total Amount</p>
                    <p class="text-2xl font-bold text-blue-600">{{ \App\Support\Money::format($order->total_amount) }}</p>
                </div>
                <div class="bg-green-50 rounded-lg p-4 text-center">
                    <p class="text-sm text-gray-500">Paid Amount</p>
                    <p class="text-2xl font-bold text-green-600">{{ \App\Support\Money::format($order->paid_amount) }}</p>
                </div>
                <div class="bg-red-50 rounded-lg p-4 text-center">
                    <p class="text-sm text-gray-500">Remaining Balance</p>
                    <p class="text-2xl font-bold text-red-600">{{ \App\Support\Money::format($order->remaining_amount) }}</p>
                </div>
            </div>
            
            <!-- Visual Suit Style Selections & Assigned Staff -->
            @if(!empty($order->style_options) || $order->cuttingMaster || $order->tailor || ($order->measurement && $order->measurement->hasCardStyles()))
            <div class="mb-6 p-5 rounded-2xl bg-[#141418] text-white border border-amber-500/20 space-y-4">
                <div class="flex flex-wrap justify-between items-center gap-3">
                    <h4 class="font-bold text-amber-400 text-sm uppercase tracking-wider">Tailoring Specifications &amp; Staff</h4>
                    <div class="flex flex-wrap gap-3 text-xs">
                        @if($order->cuttingMaster)
                            <span class="px-3 py-1 rounded-full bg-white/10">Cutter: <strong class="text-amber-300">{{ $order->cuttingMaster->name }}</strong></span>
                        @endif
                        @if($order->tailor)
                            <span class="px-3 py-1 rounded-full bg-white/10">Tailor: <strong class="text-amber-300">{{ $order->tailor->name }}</strong></span>
                        @endif
                    </div>
                </div>
                @if(!empty($order->style_options))
                <div class="flex flex-wrap gap-2">
                    @foreach($order->style_options as $key => $val)
                        @if($val)
                        <span class="px-3 py-1.5 rounded-xl bg-amber-500/15 border border-amber-500/30 text-xs">
                            <span class="text-gray-400">{{ ucfirst(str_replace('_', ' ', $key)) }}:</span>
                            <strong class="text-amber-300 ml-1">{{ $val }}</strong>
                        </span>
                        @endif
                    @endforeach
                </div>
                @endif
                @if($order->measurement && $order->measurement->hasCardStyles())
                <div class="flex flex-wrap gap-2 items-center">
                    <span class="text-[11px] uppercase tracking-wider text-gray-400">Measurement Card:</span>
                    @foreach(\App\Models\Measurement::STYLES as $group => $def)
                        @if($order->measurement->styleLabel($group))
                            <span class="px-3 py-1.5 rounded-xl bg-white/5 border border-white/15 text-xs">
                                <span class="text-gray-400">{{ $def['label'] }}:</span>
                                <strong class="text-amber-300 ml-1">{{ $order->measurement->styleLabel($group) }}</strong>
                            </span>
                        @endif
                    @endforeach
                    @foreach($order->measurement->extraOptionLabels() as $lbl)
                        <span class="px-3 py-1.5 rounded-full bg-amber-500 text-[#141418] text-xs font-bold">{{ $lbl }}</span>
                    @endforeach
                    <a href="{{ route('measurements.print', $order->measurement) }}" class="text-xs text-amber-400 hover:underline"><i class="fas fa-print mr-1"></i>Card Slip</a>
                </div>
                @endif
            </div>
            @endif

            <!-- Status Update Section (for Tailor/Admin) -->
            @if(auth()->user()->isAdmin() || auth()->user()->isTailor())
            <div class="mb-6 p-4 bg-yellow-50 rounded-lg">
                <h4 class="font-semibold text-gray-800 mb-3">Update Order Status</h4>
                @if($order->status === 'ready' && ($order->whatsappReadyUrl ?? null))
                <a href="{{ $order->whatsappReadyUrl }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700"><i class="fab fa-whatsapp"></i> WhatsApp: Order Ready ({{ \App\Support\Money::format($order->remaining_amount) }} due)</a>
                @endif
                @if($order->stock_consumed_at)
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-50 text-amber-800 text-xs font-semibold"><i class="fas fa-cut"></i> Fabric issued {{ $order->stock_consumed_at->format('d M, h:i A') }}</span>
                @endif
                <form action="{{ route('orders.update-status', $order) }}" method="POST" class="flex flex-wrap gap-3 items-end">
                    @csrf
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                        <select name="status" class="w-full border rounded-lg px-3 py-2">
                            <option value="pending" {{ $order->status == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="confirmed" {{ $order->status == 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                            <option value="cutting" {{ $order->status == 'cutting' ? 'selected' : '' }}>Cutting</option>
                            <option value="stitching" {{ $order->status == 'stitching' ? 'selected' : '' }}>Stitching</option>
                            <option value="quality_check" {{ $order->status == 'quality_check' ? 'selected' : '' }}>Quality Check</option>
                            <option value="ready" {{ $order->status == 'ready' ? 'selected' : '' }}>Ready</option>
                            <option value="delivered" {{ $order->status == 'delivered' ? 'selected' : '' }}>Delivered</option>
                            <option value="cancelled" {{ $order->status == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Notes (Optional)</label>
                        <input type="text" name="notes" placeholder="Add status update notes" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                        Update Status
                    </button>
                </form>
            </div>
            @endif
            
            <!-- Order Status Timeline -->
            <div class="mb-6">
                <h4 class="font-semibold text-gray-800 mb-3">Order Timeline</h4>
                <div class="space-y-2">
                    @foreach($order->statusLogs as $log)
                    <div class="flex items-start gap-3 p-3 bg-gray-50 rounded-lg">
                        <div class="w-2 h-2 mt-2 rounded-full bg-blue-500"></div>
                        <div class="flex-1">
                            <p class="font-medium text-gray-800">{{ ucfirst(str_replace('_', ' ', $log->status)) }}</p>
                            <p class="text-sm text-gray-500">{{ $log->created_at->format('d M Y, h:i A') }}</p>
                            @if($log->notes)
                            <p class="text-sm text-gray-600 mt-1">Note: {{ $log->notes }}</p>
                            @endif
                        </div>
                        <div class="text-xs text-gray-400">by {{ $log->changer->name ?? 'System' }}</div>
                    </div>
                    @endforeach
                </div>
            </div>
            
            <!-- Notes -->
            @if($order->notes)
            <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                <p class="text-xs text-gray-500 uppercase">Order Notes</p>
                <p class="mt-1 text-gray-700">{{ $order->notes }}</p>
            </div>
            @endif
            
            <!-- Action Buttons -->
            <div class="flex flex-wrap gap-3 pt-4 border-t">
                @if($order->remaining_amount > 0)
                <a href="{{ route('payments.create', ['order_id' => $order->id]) }}" 
                   class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white px-5 py-2.5 rounded-lg transition">
                    <i class="fas fa-credit-card"></i>
                    <span>Receive Payment</span>
                </a>
                @endif
                @if($order->status != 'delivered' && $order->status != 'cancelled')
                <a href="{{ route('orders.edit', $order) }}" 
                   class="inline-flex items-center gap-2 bg-yellow-600 hover:bg-yellow-700 text-white px-5 py-2.5 rounded-lg transition">
                    <i class="fas fa-edit"></i>
                    <span>Edit Order</span>
                </a>
                @endif
                <a href="{{ route('orders.index') }}" 
                   class="inline-flex items-center gap-2 bg-gray-500 hover:bg-gray-600 text-white px-5 py-2.5 rounded-lg transition">
                    <i class="fas fa-arrow-left"></i>
                    <span>Back to Orders</span>
                </a>
                <a href="{{ route('invoices.a4', ['order' => $order, 'print' => 1]) }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 bg-[#141418] hover:bg-black text-amber-400 px-5 py-2.5 rounded-lg transition">
                    <i class="fas fa-print"></i>
                    <span>Print A4 Slip</span>
                </a>
                <a href="{{ route('invoices.thermal', ['order' => $order, 'print' => 1]) }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 bg-gray-800 hover:bg-gray-900 text-amber-400 px-5 py-2.5 rounded-lg transition">
                    <i class="fas fa-receipt"></i>
                    <span>Thermal Receipt</span>
                </a>
                <a href="{{ route('invoices.pdf', $order) }}"
                   class="inline-flex items-center gap-2 bg-red-600 hover:bg-red-700 text-white px-5 py-2.5 rounded-lg transition">
                    <i class="fas fa-file-pdf"></i>
                    <span>Download PDF</span>
                </a>
            </div>
            
        </div>
    </div>
    
</div>

@endsection