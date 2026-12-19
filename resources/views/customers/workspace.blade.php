@extends('layouts.master')

@section('title', 'Customer Page - ' . $customer->name)
@section('page_title', 'Customer Page')
@section('page_subtitle', $customer->name . ' · ' . ($customer->phone ?? 'No phone'))

@section('content')
@php
    $editMode = request()->boolean('edit') || $errors->any();
    $canManageOpeningBalance = auth()->user()->hasRole(['master_admin', 'admin']);
    $waNumber = preg_replace('/\D+/', '', (string) ($customer->whatsapp_number ?: $customer->phone));
    if (str_starts_with($waNumber, '0')) {
        $waNumber = '92' . substr($waNumber, 1);
    }
    $initials = collect(explode(' ', trim($customer->name)))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('');
@endphp

<div class="w-full space-y-6">
    @if($errors->any())
        <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm">
            <div class="font-bold mb-1">Please fix these customer details:</div>
            <ul class="list-disc ml-5">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <section class="bg-[#141418] text-white rounded-3xl shadow-lg overflow-hidden border border-amber-500/20">
        <div class="p-5 sm:p-7 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="flex items-center gap-4 min-w-0">
                <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-3xl bg-gradient-to-br from-amber-400 to-amber-600 text-[#141418] flex items-center justify-center shadow-md shrink-0">
                    <span class="text-2xl sm:text-3xl font-extrabold uppercase">{{ $initials ?: 'C' }}</span>
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-2xl sm:text-3xl font-extrabold truncate">{{ $customer->name }}</h2>
                        @if($customer->is_active)
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-400/20"><i class="fas fa-check-circle mr-1"></i> Active</span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-red-500/15 text-red-300 border border-red-400/20"><i class="fas fa-times-circle mr-1"></i> Inactive</span>
                        @endif
                    </div>
                    <p class="text-sm text-gray-300 mt-1">
                        Customer since {{ $customer->created_at?->format('d M Y') }}
                        · {{ $customer->branch?->name ?? 'All Shops' }}
                    </p>
                    <p class="text-sm text-amber-300 mt-1 break-words">
                        <i class="fas fa-phone-alt mr-1"></i>{{ $customer->phone ?? 'No phone' }}
                        @if($customer->email)<span class="text-gray-400 mx-1">·</span><i class="fas fa-envelope mr-1"></i>{{ $customer->email }}@endif
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 shrink-0">
                <a href="{{ route('measurements.create', ['customer_id' => $customer->id, 'return_to' => 'workspace']) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 text-[#141418] text-xs font-extrabold hover:bg-amber-400 transition">
                    <i class="fas fa-ruler-combined"></i> New Measurement
                </a>
                <a href="{{ route('orders.create', ['customer_id' => $customer->id]) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 text-white text-xs font-bold hover:bg-white/20 transition">
                    <i class="fas fa-shopping-bag"></i> New Order
                </a>
                <a href="{{ route('customers.ledger', $customer) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 text-white text-xs font-bold hover:bg-white/20 transition">
                    <i class="fas fa-book"></i> Ledger
                </a>
                @if($waNumber)
                    <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-500 transition">
                        <i class="fab fa-whatsapp"></i> WhatsApp
                    </a>
                @endif
            </div>
        </div>
    </section>

    <section class="grid grid-cols-2 xl:grid-cols-5 gap-4">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-5 border-l-4 border-l-blue-500">
            <p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Orders</p>
            <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 mt-1">{{ $stats['orders_count'] }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-5 border-l-4 border-l-purple-500">
            <p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Measurements</p>
            <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 mt-1">{{ $stats['measurements_count'] }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-5 border-l-4 border-l-emerald-500">
            <p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Total Spent</p>
            <p class="text-xl sm:text-2xl font-extrabold text-emerald-600 mt-1">{{ \App\Support\Money::format($stats['total_spent']) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-5 border-l-4 border-l-orange-500">
            <p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Baqaya</p>
            <p class="text-xl sm:text-2xl font-extrabold text-orange-600 mt-1">{{ \App\Support\Money::format($stats['pending_balance']) }}</p>
            @if(\App\Support\Money::toPaisa($stats['advance_balance']) > 0)
                <p class="text-[11px] text-emerald-600 mt-1">Advance {{ \App\Support\Money::format($stats['advance_balance']) }}</p>
            @endif
        </div>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 sm:p-5 border-l-4 border-l-amber-500 col-span-2 xl:col-span-1">
            <p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Opening Balance</p>
            <p class="text-xl sm:text-2xl font-extrabold text-gray-900 mt-1">{{ \App\Support\Money::format($customer->opening_balance ?? 0) }}</p>
        </div>
    </section>

    <section id="customer-details" class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-5 sm:px-7 py-5 border-b border-gray-100 bg-[#faf9f6] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-lg font-extrabold text-gray-900 flex items-center gap-2"><i class="fas fa-id-card text-amber-600"></i> Customer Details</h3>
                <p class="text-xs text-gray-500 mt-1">Name, phone, email, address, notes aur balance — sab yahin edit ho sakta hai.</p>
            </div>
            <button type="button" id="customerEditToggle" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#141418] text-amber-400 text-xs font-extrabold hover:bg-gray-900 transition">
                <i class="fas fa-edit"></i> <span>{{ $editMode ? 'Close Edit' : 'Edit Customer' }}</span>
            </button>
        </div>

        <div id="customerReadMode" class="{{ $editMode ? 'hidden' : '' }} p-5 sm:p-7">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                <div class="bg-gray-50 rounded-2xl p-4"><p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Full Name</p><p class="font-bold text-gray-900 mt-1">{{ $customer->name }}</p></div>
                <div class="bg-gray-50 rounded-2xl p-4"><p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Phone Number</p><p class="font-bold text-gray-900 mt-1">{{ $customer->phone ?? 'Not provided' }}</p></div>
                <div class="bg-gray-50 rounded-2xl p-4"><p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">WhatsApp</p><p class="font-bold text-gray-900 mt-1">{{ $customer->whatsapp_number ?? 'Not provided' }}</p></div>
                <div class="bg-gray-50 rounded-2xl p-4"><p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Email Address</p><p class="font-bold text-gray-900 mt-1 break-all">{{ $customer->email ?? 'Not provided' }}</p></div>
                <div class="bg-gray-50 rounded-2xl p-4"><p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">City</p><p class="font-bold text-gray-900 mt-1">{{ $customer->city ?? 'Not provided' }}</p></div>
                <div class="bg-gray-50 rounded-2xl p-4"><p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Assigned Shop</p><p class="font-bold text-gray-900 mt-1">{{ $customer->branch?->name ?? 'All Shops' }}</p></div>
                <div class="bg-gray-50 rounded-2xl p-4 md:col-span-2"><p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Address</p><p class="font-bold text-gray-900 mt-1 whitespace-pre-line">{{ $customer->address ?? 'Not provided' }}</p></div>
                <div class="bg-gray-50 rounded-2xl p-4"><p class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Opening Balance</p><p class="font-bold text-gray-900 mt-1">{{ \App\Support\Money::format($customer->opening_balance ?? 0) }}</p></div>
                <div class="bg-amber-50 rounded-2xl p-4 md:col-span-2 xl:col-span-3"><p class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Notes</p><p class="font-semibold text-amber-900 mt-1 whitespace-pre-line">{{ $customer->notes ?: 'No notes saved.' }}</p></div>
            </div>
        </div>

        <div id="customerEditMode" class="{{ $editMode ? '' : 'hidden' }} p-5 sm:p-7">
            <form id="customerWorkspaceForm" action="{{ route('customers.update', $customer) }}" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="return_to" value="workspace">
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wide text-gray-600 mb-2">Full Name *</label>
                        <input type="text" name="name" value="{{ old('name', $customer->name) }}" required class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500 @error('name') border-red-500 @enderror">
                        @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wide text-gray-600 mb-2">Phone Number *</label>
                        <input type="text" name="phone" value="{{ old('phone', $customer->phone) }}" required maxlength="20" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500 @error('phone') border-red-500 @enderror">
                        @error('phone')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wide text-gray-600 mb-2">WhatsApp Number</label>
                        <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $customer->whatsapp_number) }}" maxlength="20" placeholder="e.g. 0300 1234567" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500 @error('whatsapp_number') border-red-500 @enderror">
                        @error('whatsapp_number')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wide text-gray-600 mb-2">Email Address</label>
                        <input type="email" name="email" value="{{ old('email', $customer->email) }}" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500 @error('email') border-red-500 @enderror">
                        @error('email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wide text-gray-600 mb-2">City</label>
                        <input type="text" name="city" value="{{ old('city', $customer->city) }}" maxlength="100" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500 @error('city') border-red-500 @enderror">
                        @error('city')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wide text-gray-600 mb-2">Assigned Shop / Branch</label>
                        <select name="branch_id" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm bg-white focus:outline-none focus:border-amber-500 @error('branch_id') border-red-500 @enderror">
                            <option value="">All Shops (Any Branch)</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" {{ (string) old('branch_id', $customer->branch_id) === (string) $branch->id ? 'selected' : '' }}>{{ $branch->name }}@if($branch->city) ({{ $branch->city }})@endif</option>
                            @endforeach
                        </select>
                        @error('branch_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-extrabold uppercase tracking-wide text-gray-600 mb-2">Address</label>
                        <textarea name="address" rows="3" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500 @error('address') border-red-500 @enderror">{{ old('address', $customer->address) }}</textarea>
                        @error('address')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wide text-gray-600 mb-2">Opening Balance / Baqaya (Rs)</label>
                        <input type="number" name="opening_balance" step="0.01" value="{{ old('opening_balance', $customer->opening_balance) }}" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500 @error('opening_balance') border-red-500 @enderror" {{ $canManageOpeningBalance ? '' : 'disabled' }}>
                        <p class="text-[11px] text-gray-500 mt-1">Current ledger balance: {{ \App\Support\Money::format($stats['ledger_balance']) }}. {{ $canManageOpeningBalance ? 'Admin editable.' : 'Admin only.' }}</p>
                        @error('opening_balance')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div class="md:col-span-2 xl:col-span-3">
                        <label class="block text-xs font-extrabold uppercase tracking-wide text-gray-600 mb-2">Notes</label>
                        <textarea name="notes" rows="3" maxlength="1000" placeholder="Customer fitting, fabric ya special notes..." class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-amber-500 @error('notes') border-red-500 @enderror">{{ old('notes', $customer->notes) }}</textarea>
                        @error('notes')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wide text-gray-600 mb-2">Status</label>
                        <div class="flex gap-4 pt-2">
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700"><input type="radio" name="is_active" value="1" class="text-amber-600" {{ (string) old('is_active', $customer->is_active ? '1' : '0') === '1' ? 'checked' : '' }}> Active</label>
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700"><input type="radio" name="is_active" value="0" class="text-red-600" {{ (string) old('is_active', $customer->is_active ? '1' : '0') === '0' ? 'checked' : '' }}> Inactive</label>
                        </div>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row gap-3 mt-6 pt-5 border-t border-gray-100">
                    <button type="submit" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-[#141418] text-amber-400 text-sm font-extrabold hover:bg-gray-900 transition"><i class="fas fa-save"></i> Save Customer</button>
                    <button type="button" id="customerEditCancel" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-white border border-gray-200 text-gray-700 text-sm font-bold hover:bg-gray-50 transition">Cancel</button>
                </div>
            </form>
        </div>
    </section>

    <section class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-5 sm:px-7 py-5 border-b border-gray-100 bg-[#faf9f6] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-lg font-extrabold text-gray-900 flex items-center gap-2"><i class="fas fa-ruler-combined text-purple-600"></i> Measurements</h3>
                <p class="text-xs text-gray-500 mt-1">Har measurement card yahin se view, print aur edit ho sakta hai.</p>
            </div>
            <a href="{{ route('measurements.create', ['customer_id' => $customer->id, 'return_to' => 'workspace']) }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 text-[#141418] text-xs font-extrabold hover:bg-amber-400 transition"><i class="fas fa-plus"></i> New Measurement</a>
        </div>
        <div class="p-5 sm:p-7">
            @if($customer->measurements->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    @foreach($customer->measurements as $measurement)
                        <article id="measurement-{{ $measurement->id }}" class="bg-[#faf9f6] border border-[#eee9da] rounded-3xl p-5 shadow-sm flex flex-col {{ ($highlightMeasurementId ?? null) === $measurement->id ? 'search-highlight ring-4 ring-amber-400 border-amber-400' : '' }}">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h4 class="font-extrabold text-gray-900 truncate">{{ $measurement->name ?? 'Standard Measurements' }}</h4>
                                    <p class="text-[11px] text-gray-400 mt-0.5">Card No. {{ $measurement->id }} · {{ $measurement->created_at?->format('d M Y') }}</p>
                                </div>
                                @if($measurement->is_default)
                                    <span class="px-2 py-1 rounded-full bg-amber-100 text-amber-800 text-[10px] font-extrabold shrink-0"><i class="fas fa-star"></i> Default</span>
                                @endif
                            </div>

                            <div class="grid grid-cols-4 gap-2 mt-4 text-center">
                                @foreach(\App\Models\Measurement::CORE_FIELDS as $field => [$roman, $urdu, $english])
                                    <div class="bg-white border border-[#eee9da] rounded-xl px-1 py-2">
                                        <p class="text-[9px] font-bold uppercase tracking-wide text-gray-400 truncate">{{ $roman }}</p>
                                        <p class="text-base font-extrabold text-gray-900">{{ $measurement->cardValue($field) ?? '—' }}</p>
                                    </div>
                                @endforeach
                            </div>

                            @if($measurement->hasCardStyles() || $measurement->fabric_preference || $measurement->notes)
                                <div class="flex flex-wrap gap-1.5 mt-4">
                                    @foreach(\App\Models\Measurement::STYLES as $group => $def)
                                        @if($measurement->styleLabel($group))
                                            <span class="inline-block px-2 py-1 rounded-full bg-[#141418] text-amber-400 text-[10px] font-bold">{{ $def['label'] }}: {{ $measurement->styleLabel($group) }}</span>
                                        @endif
                                    @endforeach
                                    @foreach($measurement->extraOptionLabels() as $label)
                                        <span class="inline-block px-2 py-1 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">{{ $label }}</span>
                                    @endforeach
                                </div>
                                @if($measurement->fabric_preference)<p class="text-xs text-gray-600 mt-3"><strong>Fabric:</strong> {{ $measurement->fabric_preference }}</p>@endif
                                @if($measurement->notes)<p class="text-xs text-gray-600 mt-1"><strong>Notes:</strong> {{ $measurement->notes }}</p>@endif
                            @endif

                            <div class="flex flex-wrap gap-2 mt-5 pt-4 border-t border-[#eee9da] mt-auto">
                                <a href="{{ route('measurements.show', $measurement) }}" class="px-3 py-2 rounded-lg bg-white border border-gray-200 text-blue-700 text-[11px] font-extrabold hover:bg-blue-50"><i class="fas fa-eye mr-1"></i>View</a>
                                <a href="{{ route('measurements.edit', ['measurement' => $measurement, 'return_to' => 'workspace']) }}" class="px-3 py-2 rounded-lg bg-[#141418] text-amber-400 text-[11px] font-extrabold hover:bg-gray-900"><i class="fas fa-edit mr-1"></i>Edit</a>
                                <a href="{{ route('measurements.print', ['measurement' => $measurement, 'return_to' => 'workspace']) }}" class="px-3 py-2 rounded-lg bg-amber-500 text-[#141418] text-[11px] font-extrabold hover:bg-amber-400"><i class="fas fa-print mr-1"></i>Print</a>
                                <a href="{{ route('orders.create', ['customer_id' => $customer->id, 'measurement_id' => $measurement->id]) }}" class="px-3 py-2 rounded-lg bg-emerald-600 text-white text-[11px] font-extrabold hover:bg-emerald-500"><i class="fas fa-copy mr-1"></i>New Order</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="text-center py-10">
                    <i class="fas fa-ruler-combined text-4xl text-gray-300"></i>
                    <p class="text-gray-500 mt-3">Is customer ki koi measurement save nahi hai.</p>
                    <a href="{{ route('measurements.create', ['customer_id' => $customer->id, 'return_to' => 'workspace']) }}" class="inline-flex items-center gap-2 mt-4 px-4 py-2.5 rounded-xl bg-amber-500 text-[#141418] text-xs font-extrabold hover:bg-amber-400"><i class="fas fa-plus"></i> Pehli Measurement Add Karen</a>
                </div>
            @endif
        </div>
    </section>

    <section class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-5 sm:px-7 py-5 border-b border-gray-100 bg-[#faf9f6] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-lg font-extrabold text-gray-900 flex items-center gap-2"><i class="fas fa-shopping-bag text-blue-600"></i> Recent Orders</h3>
                <p class="text-xs text-gray-500 mt-1">Status, Tracking ID, total aur baqaya ek nazar mein.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('orders.create', ['customer_id' => $customer->id]) }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-extrabold hover:bg-emerald-500 transition"><i class="fas fa-plus"></i> New Order</a>
                @if($stats['orders_count'] > $customer->orders->count())
                    <a href="{{ route('orders.index', ['search' => $customer->phone ?: $customer->name]) }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-gray-200 text-gray-700 text-xs font-extrabold hover:bg-gray-50 transition">View All Orders</a>
                @endif
            </div>
        </div>
        <div class="p-5 sm:p-7">
            @if($customer->orders->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    @foreach($customer->orders as $order)
                        @php
                            $itemsSummary = $order->items->map(fn ($item) => ($item->design_name ?: 'Custom Suit') . ' × ' . $item->quantity)->implode(', ');
                        @endphp
                        <article id="order-{{ $order->id }}" class="border border-gray-100 rounded-3xl p-5 shadow-sm bg-white flex flex-col {{ ($highlightOrderId ?? null) === $order->id ? 'search-highlight ring-4 ring-amber-400 border-amber-400' : '' }}">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-mono font-extrabold text-gray-900">{{ $order->order_number }}</p>
                                    <p class="text-[11px] text-gray-400 mt-0.5">{{ ($order->order_date ?? $order->created_at)?->format('d M Y') }}@if($order->delivery_date) · Delivery {{ $order->delivery_date->format('d M Y') }}@endif</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold {{ $order->status_badge }}">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span>
                            </div>
                            <div class="mt-4 bg-gray-50 rounded-2xl p-3">
                                <p class="text-[10px] font-bold uppercase tracking-wide text-gray-500">Tracking ID</p>
                                <p class="font-mono font-extrabold text-gray-900 mt-0.5">{{ $order->tracking_code ?? '—' }}</p>
                            </div>
                            @if($itemsSummary)<p class="text-xs text-gray-600 mt-3">{{ $itemsSummary }}</p>@endif
                            <div class="grid grid-cols-3 gap-2 mt-4 text-center">
                                <div><p class="text-[10px] uppercase text-gray-400 font-bold">Total</p><p class="text-sm font-extrabold text-gray-900">{{ \App\Support\Money::format($order->total_amount) }}</p></div>
                                <div><p class="text-[10px] uppercase text-gray-400 font-bold">Paid</p><p class="text-sm font-extrabold text-emerald-600">{{ \App\Support\Money::format($order->paid_amount) }}</p></div>
                                <div><p class="text-[10px] uppercase text-gray-400 font-bold">Remaining</p><p class="text-sm font-extrabold text-orange-600">{{ \App\Support\Money::format($order->remaining_amount) }}</p></div>
                            </div>
                            <a href="{{ route('orders.show', $order) }}" class="mt-5 pt-4 border-t border-gray-100 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#141418] text-amber-400 text-xs font-extrabold hover:bg-gray-900 transition mt-auto"><i class="fas fa-eye"></i> View Order</a>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="text-center py-10">
                    <i class="fas fa-shopping-bag text-4xl text-gray-300"></i>
                    <p class="text-gray-500 mt-3">Is customer ka koi order nahi hai.</p>
                    <a href="{{ route('orders.create', ['customer_id' => $customer->id]) }}" class="inline-flex items-center gap-2 mt-4 px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-extrabold hover:bg-emerald-500"><i class="fas fa-plus"></i> Pehla Order Banayen</a>
                </div>
            @endif
        </div>
    </section>

    <section class="bg-[#141418] text-white rounded-3xl shadow-sm border border-amber-500/20 p-5 sm:p-7">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div>
                <h3 class="text-lg font-extrabold flex items-center gap-2"><i class="fas fa-wallet text-amber-400"></i> Ledger Summary</h3>
                <p class="text-xs text-gray-300 mt-1">Opening balance + billed orders − payments = current baqaya/advance.</p>
            </div>
            <a href="{{ route('customers.ledger', $customer) }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 text-[#141418] text-xs font-extrabold hover:bg-amber-400 transition"><i class="fas fa-book"></i> Full Ledger & Statement</a>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mt-5 text-center">
            <div class="bg-white/5 rounded-2xl p-4"><p class="text-[10px] uppercase tracking-wide text-gray-400 font-bold">Opening</p><p class="font-extrabold mt-1">{{ \App\Support\Money::format($customer->opening_balance ?? 0) }}</p></div>
            <div class="bg-white/5 rounded-2xl p-4"><p class="text-[10px] uppercase tracking-wide text-gray-400 font-bold">Billed</p><p class="font-extrabold mt-1">{{ \App\Support\Money::format($stats['billed']) }}</p></div>
            <div class="bg-white/5 rounded-2xl p-4"><p class="text-[10px] uppercase tracking-wide text-gray-400 font-bold">Paid</p><p class="font-extrabold text-emerald-300 mt-1">{{ \App\Support\Money::format($stats['paid']) }}</p></div>
            <div class="bg-white/5 rounded-2xl p-4"><p class="text-[10px] uppercase tracking-wide text-gray-400 font-bold">Baqaya</p><p class="font-extrabold text-orange-300 mt-1">{{ \App\Support\Money::format($stats['pending_balance']) }}</p></div>
            <div class="bg-white/5 rounded-2xl p-4 col-span-2 lg:col-span-1"><p class="text-[10px] uppercase tracking-wide text-gray-400 font-bold">Advance</p><p class="font-extrabold text-emerald-300 mt-1">{{ \App\Support\Money::format($stats['advance_balance']) }}</p></div>
        </div>
    </section>
</div>

<script>
    (function () {
        var toggle = document.getElementById('customerEditToggle');
        var cancel = document.getElementById('customerEditCancel');
        var readMode = document.getElementById('customerReadMode');
        var editMode = document.getElementById('customerEditMode');
        var form = document.getElementById('customerWorkspaceForm');
        function setEditMode(open) {
            if (!readMode || !editMode || !toggle) return;
            readMode.classList.toggle('hidden', open);
            editMode.classList.toggle('hidden', !open);
            toggle.querySelector('span').textContent = open ? 'Close Edit' : 'Edit Customer';
            if (open) {
                var first = editMode.querySelector('input[name="name"]');
                if (first) first.focus();
            }
        }
        toggle?.addEventListener('click', function () {
            setEditMode(editMode.classList.contains('hidden'));
        });
        cancel?.addEventListener('click', function () {
            form?.reset();
            setEditMode(false);
        });

        // Global Search landing: scroll to the highlighted order/measurement.
        var highlighted = document.querySelector('.search-highlight');
        if (highlighted) {
            window.setTimeout(function () {
                highlighted.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 150);
            window.setTimeout(function () {
                highlighted.classList.remove('ring-4', 'ring-amber-400', 'border-amber-400');
            }, 6000);
        }
    })();
</script>
@endsection
