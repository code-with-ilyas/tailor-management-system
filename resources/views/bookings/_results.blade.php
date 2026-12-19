    <!-- Online Bookings Approval Queue -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm table-wrap">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="font-bold text-gray-900">Online Booking Approval Queue</h3>
            <a href="{{ storefront_route('booking.public') }}" target="_blank" class="text-xs font-semibold text-amber-600 hover:underline">
                Open Public Booking Page <i class="fas fa-external-link-alt ml-1"></i>
            </a>
        </div>
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Code</th>
                    <th class="px-5 py-3.5">Customer</th>
                    <th class="px-5 py-3.5 col-med">Suit &amp; Fabric</th>
                    <th class="px-5 py-3.5 col-med">Delivery Date</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($bookings as $booking)
                <tr>
                    <td class="px-5 py-4 font-mono text-xs font-bold text-gray-900">{{ $booking->booking_code }}</td>
                    <td class="px-5 py-4">
                        <div class="font-semibold text-gray-900">{{ $booking->customer_name }}</div>
                        <div class="text-xs text-gray-500">{{ $booking->phone }}</div>
                    </td>
                    <td class="px-5 py-4 col-med">
                        <div class="font-medium">{{ $booking->suit_type }}</div>
                        <div class="text-xs text-gray-500">{{ $booking->fabric_choice ?? 'Standard' }}</div>
                    </td>
                    <td class="px-5 py-4 text-gray-600 col-med">{{ $booking->preferred_delivery_date?->format('d M Y') ?? '-' }}</td>
                    <td class="px-5 py-4">
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $booking->status === 'converted' ? 'bg-emerald-100 text-emerald-700' : (in_array($booking->status, ['cancelled','rejected']) ? 'bg-red-100 text-red-700' : ($booking->status === 'confirmed' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-800')) }}">
                            {{ ucfirst($booking->status) }}
                        </span>
                    </td>
                    <td class="px-5 py-4 text-right space-x-2">
                        @if($booking->convertedOrder)
                            <a href="{{ route('orders.show', $booking->convertedOrder) }}" class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 text-xs font-semibold">
                                View {{ $booking->convertedOrder->order_number }}
                            </a>
                        @elseif(in_array($booking->status, ['pending','confirmed']))
                            @php $matched = \App\Http\Controllers\OnlineBookingController::matchDesign($booking); @endphp
                            <details class="inline-block text-left">
                                <summary class="px-3 py-1.5 rounded-lg bg-[#141418] text-amber-400 text-xs font-semibold hover:bg-gray-900 cursor-pointer list-none">Convert to Order</summary>
                                <form action="{{ route('bookings.approve', $booking) }}" method="POST" class="mt-2 p-3 bg-gray-50 rounded-xl border border-gray-200 space-y-2 w-64">
                                    @csrf
                                    <label class="block text-[11px] font-semibold text-gray-500">Design (price source)</label>
                                    <select name="design_id" class="w-full rounded-lg border-gray-300 text-xs">
                                        @foreach($designs as $d)
                                            <option value="{{ $d->id }}" {{ $matched && $matched->id === $d->id ? 'selected' : '' }}>{{ $d->name }} — {{ \App\Support\Money::format($d->price) }}</option>
                                        @endforeach
                                    </select>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block text-[11px] font-semibold text-gray-500">Qty</label>
                                            <input type="number" name="quantity" value="1" min="1" class="w-full rounded-lg border-gray-300 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-gray-500">Price override</label>
                                            <input type="number" name="unit_price" step="0.01" placeholder="{{ $matched ? number_format($matched->price, 2, '.', '') : '' }}" class="w-full rounded-lg border-gray-300 text-xs">
                                        </div>
                                    </div>
                                    <button type="submit" class="w-full px-3 py-1.5 rounded-lg bg-[#141418] text-amber-400 text-xs font-semibold">Create Order</button>
                                </form>
                            </details>
                            @if($booking->status === 'pending')
                            <form action="{{ route('bookings.confirm', $booking) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 text-xs font-semibold hover:bg-blue-100">Confirm</button>
                            </form>
                            @endif
                            <form action="{{ route('bookings.reject', $booking) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-semibold hover:bg-red-100">Cancel</button>
                            </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-5 py-8 text-center text-gray-500">No online bookings yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $bookings->links() }}</div>
