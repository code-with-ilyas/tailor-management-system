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

    <form method="GET" action="{{ route('bookings.index') }}" data-live-search data-live-target="#bookings-results" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <i class="fas fa-search absolute left-4 top-3.5 text-gray-400"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search booking code, customer, phone or suit type..." autocomplete="off" class="w-full pl-11 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>
            <select name="status" class="px-3 py-2.5 border border-gray-200 rounded-xl text-sm">
                <option value="">All Statuses</option>
                @foreach(['pending' => 'Pending', 'confirmed' => 'Confirmed', 'converted' => 'Converted', 'cancelled' => 'Cancelled'] as $status => $label)
                    <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div id="bookings-results">
        @include('bookings._results')
    </div>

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
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Action</th>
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
                    <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $log->status === 'sent' ? 'bg-emerald-100 text-emerald-700' : ($log->status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') }}">{{ $log->status }}</span></td>
                    <td class="px-5 py-3 text-right space-x-1">
                        @if($log->action_url && $log->status === 'queued')
                            <a href="{{ $log->action_url }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[11px] font-semibold"><i class="fab fa-whatsapp mr-1"></i>Open WhatsApp</a>
                            <form action="{{ route('notifications.mark-sent', $log) }}" method="POST" class="inline">@csrf<button class="px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 text-[11px] font-semibold">Mark Sent</button></form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="px-5 py-8 text-center text-gray-500">No notification logs yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
