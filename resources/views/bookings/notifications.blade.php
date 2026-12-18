@extends('layouts.master')

@section('title', 'Notification Logs - ' . ($activeBranch->name ?? 'Bespoke Tailor'))
@section('page_title', 'WhatsApp & SMS Notification Logs')
@section('page_subtitle', 'Track all automated & manual customer alerts')

@section('content')
<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead>
            <tr>
                <th class="px-5 py-3.5">Date</th>
                <th class="px-5 py-3.5">Channel</th>
                <th class="px-5 py-3.5">Recipient</th>
                <th class="px-5 py-3.5">Event</th>
                <th class="px-5 py-3.5">Message</th>
                <th class="px-5 py-3.5">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($notificationLogs as $log)
            <tr>
                <td class="px-5 py-3.5 text-xs text-gray-500">{{ $log->created_at->format('d M Y, h:i A') }}</td>
                <td class="px-5 py-3.5 uppercase text-xs font-bold text-emerald-700">{{ $log->channel }}</td>
                <td class="px-5 py-3.5 text-xs text-gray-700">{{ $log->recipient }}</td>
                <td class="px-5 py-3.5 text-xs">{{ ucfirst(str_replace('_', ' ', $log->event_type)) }}</td>
                <td class="px-5 py-3.5 text-xs text-gray-600">{{ $log->message }}</td>
                <td class="px-5 py-3.5"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 uppercase">{{ $log->status }}</span></td>
            </tr>
            @empty
            <tr><td colspan="6" class="px-5 py-8 text-center text-gray-500">No notification logs yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $notificationLogs->links() }}</div>
@endsection
