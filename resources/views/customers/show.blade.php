@extends('layouts.master')

@section('title', 'Customer Details - Tailor Management System')
@section('page_title', 'Customer Details')
@section('page_subtitle', 'View complete customer information')

@section('content')

<div class="space-y-6">
    
    <!-- Customer Profile Card -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        
        <!-- Header -->
        <div class="px-6 py-5 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-white">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-16 h-16 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 flex items-center justify-center shadow-md">
                        <span class="text-2xl font-bold text-white">{{ substr($customer->name, 0, 2) }}</span>
                    </div>
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">{{ $customer->name }}</h2>
                        <p class="text-sm text-gray-500">Customer since {{ $customer->created_at->format('d M Y') }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('customers.ledger', $customer) }}" class="px-4 py-2 rounded-xl bg-[#141418] text-amber-400 text-xs font-bold hover:bg-gray-900 transition">
                        <i class="fas fa-book mr-1.5"></i> Ledger &amp; Statement
                    </a>
                    @if($customer->is_active)
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                            <i class="fas fa-check-circle mr-1"></i> Active
                        </span>
                    @else
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
                            <i class="fas fa-times-circle mr-1"></i> Inactive
                        </span>
                    @endif
                </div>
            </div>
        </div>
        
        <!-- Customer Information -->
        <div class="p-6">
            <h3 class="text-md font-semibold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-info-circle mr-2 text-blue-500"></i>
                Contact Information
            </h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                
                <div class="space-y-4">
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-xs text-gray-500 uppercase mb-1">Phone Number</p>
                        <p class="text-md font-semibold text-gray-800">
                            <i class="fas fa-phone-alt text-gray-400 mr-2"></i>
                            {{ $customer->phone ?? 'Not provided' }}
                        </p>
                    </div>
                    
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-xs text-gray-500 uppercase mb-1">Email Address</p>
                        <p class="text-md font-semibold text-gray-800">
                            <i class="fas fa-envelope text-gray-400 mr-2"></i>
                            {{ $customer->email ?? 'Not provided' }}
                        </p>
                    </div>
                </div>
                
                <div class="space-y-4">
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-xs text-gray-500 uppercase mb-1">City</p>
                        <p class="text-md font-semibold text-gray-800">
                            <i class="fas fa-city text-gray-400 mr-2"></i>
                            {{ $customer->city ?? 'Not provided' }}
                        </p>
                    </div>
                    
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-xs text-gray-500 uppercase mb-1">Address</p>
                        <p class="text-md font-semibold text-gray-800">
                            <i class="fas fa-map-marker-alt text-gray-400 mr-2"></i>
                            {{ $customer->address ?? 'Not provided' }}
                        </p>
                    </div>
                </div>
                
            </div>
        </div>
        
    </div>
    
    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
        <div class="bg-white rounded-xl shadow-lg p-5 border-l-4 border-blue-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 uppercase">Total Orders</p>
                    <p class="text-2xl font-bold text-gray-800">{{ $customer->orders->count() }}</p>
                </div>
                <i class="fas fa-shopping-cart text-3xl text-blue-300"></i>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-lg p-5 border-l-4 border-green-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 uppercase">Total Spent</p>
                    <p class="text-2xl font-bold text-green-600">{{ \App\Support\Money::format($customer->orders->where('status', '!=', \App\Models\Order::STATUS_CANCELLED)->sum('total_amount')) }}</p>
                </div>
                <i class="fas fa-money-bill-wave text-3xl text-green-300"></i>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-lg p-5 border-l-4 border-purple-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 uppercase">Measurements</p>
                    <p class="text-2xl font-bold text-purple-600">{{ $customer->measurements->count() }}</p>
                </div>
                <i class="fas fa-ruler-combined text-3xl text-purple-300"></i>
            </div>
        </div>
        
        <div class="bg-white rounded-xl shadow-lg p-5 border-l-4 border-orange-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 uppercase">Pending Balance</p>
                    <p class="text-2xl font-bold text-orange-600">{{ \App\Support\Money::format($customer->balance_due) }}</p>
                </div>
                <i class="fas fa-clock text-3xl text-orange-300"></i>
            </div>
        </div>
    </div>
    
    <!-- Orders Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-white">
            <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-history text-blue-500"></i>
                Order History
            </h3>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Order #</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Date</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">Total</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Status</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($customer->orders as $order)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-3 font-mono text-sm">{{ $order->order_number }}</td>
                        <td class="px-6 py-3 text-sm">{{ $order->created_at->format('d M Y') }}</td>
                        <td class="px-6 py-3 text-right font-semibold">{{ \App\Support\Money::format($order->total_amount) }}</td>
                        <td class="px-6 py-3">
                            <span class="px-2 py-1 text-xs rounded-full {{ $order->status_badge }}">
                                {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                            </span>
                        </td>
                        <td class="px-6 py-3 text-center">
                            <a href="{{ route('orders.show', $order) }}" class="text-blue-600 hover:text-blue-800">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                            No orders found for this customer
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Measurements Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-white">
            <div class="flex justify-between items-center">
                <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-ruler-combined text-purple-500"></i>
                    Saved Measurements
                </h3>
                <a href="{{ route('measurements.create', ['customer_id' => $customer->id]) }}" 
                   class="text-sm text-blue-600 hover:text-blue-700">
                    <i class="fas fa-plus mr-1"></i> Add Measurements
                </a>
            </div>
        </div>
        
        <div class="p-5">
            @forelse($customer->measurements as $measurement)
                <div class="inline-block align-top w-full sm:w-[calc(50%-8px)] lg:w-[calc(33.333%-11px)] mr-2 mb-3 bg-[#faf9f6] border border-[#eee9da] rounded-2xl p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-bold text-gray-900 text-sm">{{ $measurement->name ?? 'Standard' }}</p>
                            <p class="text-[11px] text-gray-400">Card No. {{ $measurement->id }} · {{ $measurement->created_at?->format('d M Y') }}</p>
                        </div>
                        @if($measurement->is_default)
                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold"><i class="fas fa-star"></i> Default</span>
                        @endif
                    </div>
                    <div class="flex gap-4 mt-3 text-center">
                        <div><p class="text-[10px] uppercase tracking-wide text-gray-400">Lambai</p><p class="text-lg font-extrabold text-gray-900">{{ $measurement->cardValue('length') ?? '—' }}</p></div>
                        <div><p class="text-[10px] uppercase tracking-wide text-gray-400">Chaati</p><p class="text-lg font-extrabold text-gray-900">{{ $measurement->cardValue('chest') ?? '—' }}</p></div>
                        <div><p class="text-[10px] uppercase tracking-wide text-gray-400">Teera</p><p class="text-lg font-extrabold text-gray-900">{{ $measurement->cardValue('shoulders') ?? '—' }}</p></div>
                    </div>
                    @if($measurement->hasCardStyles())
                        <div class="flex flex-wrap gap-1 mt-3">
                            @foreach(\App\Models\Measurement::STYLES as $group => $def)
                                @if($measurement->styleLabel($group))
                                    <span class="inline-block px-2 py-0.5 rounded-full bg-[#141418] text-amber-400 text-[10px] font-semibold">{{ $def['label'] }}: {{ $measurement->styleLabel($group) }}</span>
                                @endif
                            @endforeach
                            @foreach($measurement->extraOptionLabels() as $lbl)
                                <span class="inline-block px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-semibold">{{ $lbl }}</span>
                            @endforeach
                        </div>
                    @endif
                    <div class="flex gap-2 mt-3 pt-3 border-t border-[#eee9da]">
                        <a href="{{ route('measurements.show', $measurement) }}" class="text-xs font-bold text-blue-600 hover:text-blue-800"><i class="fas fa-eye mr-1"></i>View</a>
                        <a href="{{ route('measurements.print', $measurement) }}" class="text-xs font-bold text-amber-600 hover:text-amber-800"><i class="fas fa-print mr-1"></i>Print</a>
                        <a href="{{ route('orders.create', ['customer_id' => $customer->id, 'measurement_id' => $measurement->id]) }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-800"><i class="fas fa-copy mr-1"></i>New Order</a>
                        <a href="{{ route('measurements.edit', $measurement) }}" class="text-xs font-bold text-yellow-600 hover:text-yellow-800 ml-auto"><i class="fas fa-edit mr-1"></i>Edit</a>
                    </div>
                </div>
            @empty
                <p class="text-center text-gray-500 py-6">No measurements saved for this customer</p>
            @endforelse
        </div>
    </div>
    
    <!-- Action Buttons -->
    <div class="flex gap-3">
        <a href="{{ route('customers.edit', $customer) }}" 
           class="inline-flex items-center gap-2 bg-yellow-600 hover:bg-yellow-700 text-white px-5 py-2.5 rounded-lg transition duration-200">
            <i class="fas fa-edit"></i>
            <span>Edit Customer</span>
        </a>
        <a href="{{ route('orders.create', ['customer_id' => $customer->id]) }}" 
           class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white px-5 py-2.5 rounded-lg transition duration-200">
            <i class="fas fa-shopping-cart"></i>
            <span>Create Order</span>
        </a>
        <a href="{{ route('measurements.create', ['customer_id' => $customer->id]) }}" 
           class="inline-flex items-center gap-2 bg-amber-600 hover:bg-amber-700 text-white px-5 py-2.5 rounded-lg transition duration-200">
            <i class="fas fa-ruler-combined"></i>
            <span>Add Measurements</span>
        </a>
        <a href="{{ route('customers.index') }}" 
           class="inline-flex items-center gap-2 bg-gray-500 hover:bg-gray-600 text-white px-5 py-2.5 rounded-lg transition duration-200">
            <i class="fas fa-arrow-left"></i>
            <span>Back to Customers</span>
        </a>
    </div>
    
</div>

@endsection