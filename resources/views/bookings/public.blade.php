@extends('layouts.app')

@section('content')
<section class="bg-[#141418] text-white py-14 border-b border-amber-500/20">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <span class="inline-flex items-center gap-2 px-4 py-1 rounded-full bg-amber-500/15 border border-amber-500/30 text-amber-300 text-xs font-semibold uppercase tracking-widest mb-3">
            <i class="fas fa-calendar-check"></i> Online Appointment &amp; Suit Booking
        </span>
        <h1 class="text-3xl sm:text-4xl font-bold">Book Your Bespoke Tailoring</h1>
        <p class="text-gray-300 text-sm mt-2">Submit your suit details &amp; optional measurements. Our master tailor will confirm your booking.</p>
    </div>
</section>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    @if(session('success'))
        <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
            <i class="fas fa-check-circle mr-2 text-emerald-600"></i>{{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm">
            <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
        </div>
    @endif

    <form action="{{ storefront_route('booking.submit') }}" method="POST" class="bg-white rounded-3xl border border-gray-100 shadow-lg p-6 sm:p-8 space-y-6">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Select Shop / Branch</label>
                <select name="branch_id" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm">
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ $activeBranch && $activeBranch->id === $b->id ? 'selected' : '' }}>{{ $b->name }} ({{ $b->city }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Full Name *</label>
                <input type="text" name="customer_name" required class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Phone Number *</label>
                <input type="text" name="phone" required placeholder="+92 300 0000000" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">WhatsApp Number</label>
                <input type="text" name="whatsapp_number" placeholder="+92 300 0000000" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Suit Type *</label>
                <select name="suit_type" required class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm">
                    <option value="Shalwar Kameez">Shalwar Kameez</option>
                    <option value="Two-Piece Suit">Two-Piece Suit</option>
                    <option value="Three-Piece Suit">Three-Piece Suit</option>
                    <option value="Sherwani">Sherwani</option>
                    <option value="Waistcoat">Waistcoat</option>
                    <option value="Kurta Pajama">Kurta Pajama</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Fabric Choice</label>
                <input type="text" name="fabric_choice" placeholder="e.g. Wash & Wear, Boski, Wool" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Preferred Delivery Date</label>
                <input type="date" name="preferred_delivery_date" class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm">
            </div>
        </div>

        <div class="p-4 bg-[#f8f8fa] rounded-2xl border border-gray-200/70">
            <p class="text-xs font-bold uppercase tracking-wider text-gray-600 mb-3">Optional Measurements (Inches)</p>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-3">
                @foreach(['length' => 'Length', 'chest' => 'Chest', 'waist' => 'Waist', 'shoulders' => 'Shoulder', 'sleeves' => 'Sleeve', 'collar' => 'Collar'] as $mKey => $mLabel)
                    <div>
                        <label class="block text-[11px] text-gray-500 mb-1">{{ $mLabel }}</label>
                        <input type="number" step="0.1" name="measurements[{{ $mKey }}]" class="w-full px-2.5 py-1.5 border border-gray-200 rounded-lg text-sm">
                    </div>
                @endforeach
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Style Notes / Instructions</label>
            <textarea name="notes" rows="3" placeholder="Collar, cuff, pocket preferences or fitting notes..." class="w-full px-4 py-2.5 border border-gray-200 rounded-xl text-sm"></textarea>
        </div>

        <button type="submit" class="w-full py-3.5 bg-[#141418] text-amber-400 font-bold rounded-xl hover:bg-gray-900 transition shadow-lg text-sm">
            <i class="fas fa-paper-plane mr-2"></i> Submit Online Booking
        </button>
    </form>
</div>
@endsection
