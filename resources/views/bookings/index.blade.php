@extends('layouts.master')

@section('title', 'Online Bookings & Notification Logs - ' . ($activeBranch->name ?? 'Bespoke Tailor'))
@section('page_title', 'Online Bookings & Notifications')
@section('page_subtitle', 'Approve online bookings into orders & track WhatsApp/SMS message logs')

@section('content')
<div class="space-y-6">
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">{{ session('error') }}</div>
    @endif

    <!-- Online Bookings Approval Queue -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="font-bold text-gray-900">Online Booking Approval Queue</h3>
            <a href="{{ route('booking.public') }}" target="_blank" class="text-xs font-semibold text-amber-600 hover:underline">
                Open Public Booking Page <i class="fas fa-external-link-alt ml-1"></i>
            </a>
        </div>
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Code</th>
                    <th class="px-5 py-3.5">Customer</th>
                    <th class="px-5 py-3.5">Suit &amp; Fabric</th>
                    <th class="px-5 py-3.5">Delivery Date</th>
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
                    <td class="px-5 py-4">
                        <div class="font-medium">{{ $booking->suit_type }}</div>
                        <div class="text-xs text-gray-500">{{ $booking->fabric_choice ?? 'Standard' }}</div>
                    </td>
                    <td class="px-5 py-4 text-gray-600">{{ $booking->preferred_delivery_date?->format('d M Y') ?? '-' }}</td>
                    <td class="px-5 py-4">
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $booking->status === 'converted' ? 'bg-emerald-100 text-emerald-700' : ($booking->status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') }}">
                            {{ ucfirst($booking->status) }}
                        </span>
                    </td>
                    <td class="px-5 py-4 text-right space-x-2">
                        @if($booking->convertedOrder)
                            <a href="{{ route('orders.show', $booking->convertedOrder) }}" class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 text-xs font-semibold">
                                View {{ $booking->convertedOrder->order_number }}
                            </a>
                        @elseif($booking->status === 'pending')
                            <form action="{{ route('bookings.approve', $booking) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#141418] text-amber-400 text-xs font-semibold hover:bg-gray-900">Approve &amp; Convert</button>
                            </form>
                            <form action="{{ route('bookings.reject', $booking) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-semibold hover:bg-red-100">Reject</button>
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

    <!-- WhatsApp / SMS Notification Logs -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
        <div class="px-6 py-4 border-b border-gray-100 font-bold text-gray-900">Recent WhatsApp / SMS Notification Logs</div>
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3">Date</th>
                    <th class="px-5 py-3">Channel</th>
                    <th class="px-5 py-3">Recipient</th>
                    <th class="px-5 py-3">Event</th>
                    <th class="px-5 py-3">Message</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($notificationLogs as $log)
                <tr>
                    <td class="px-5 py-3 text-xs text-gray-500">{{ $log->created_at->format('d M Y, h:i A') }}</td>
                    <td class="px-5 py-3 uppercase text-xs font-bold text-emerald-700">{{ $log->channel }}</td>
                    <td class="px-5 py-3 text-xs text-gray-700">{{ $log->recipient }}</td>
                    <td class="px-5 py-3 text-xs">{{ ucfirst(str_replace('_', ' ', $log->event_type)) }}</td>
                    <td class="px-5 py-3 text-xs text-gray-600">{{ $log->message }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-gray-500">No notification logs yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
