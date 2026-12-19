@extends('layouts.master')

@section('title', 'Notification Logs - ' . ($activeBranch->name ?? 'Bespoke Tailor'))
@section('page_title', 'WhatsApp & SMS Notification Logs')
@section('page_subtitle', 'Track all automated & manual customer alerts')

@section('content')
<div class="bg-white rounded-2xl border border-gray-100 shadow-sm table-wrap">
    <table class="w-full text-sm text-left">
        <thead>
            <tr>
                <th class="px-5 py-3.5">Date</th>
                <th class="px-5 py-3.5 col-med">Channel</th>
                <th class="px-5 py-3.5">Recipient</th>
                <th class="px-5 py-3.5 col-low">Event</th>
                <th class="px-5 py-3.5 col-low">Message</th>
                <th class="px-5 py-3.5">Status</th>
                <th class="px-5 py-3.5 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($notificationLogs as $log)
            <tr>
                <td class="px-5 py-3.5 text-xs text-gray-500">{{ $log->created_at->format('d M Y, h:i A') }}</td>
                <td class="px-5 py-3.5 uppercase text-xs font-bold text-emerald-700 col-med">{{ $log->channel }}</td>
                <td class="px-5 py-3.5 text-xs text-gray-700">{{ $log->recipient }}</td>
                <td class="px-5 py-3.5 text-xs col-low">{{ ucfirst(str_replace('_', ' ', $log->event_type)) }}</td>
                <td class="px-5 py-3.5 text-xs text-gray-600 col-low cell-truncate">{{ $log->message }}</td>
                <td class="px-5 py-3.5"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $log->status === 'sent' ? 'bg-emerald-100 text-emerald-700' : ($log->status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') }}">{{ $log->status }}</span>@if($log->error)<div class="text-[10px] text-red-500 mt-0.5">{{ $log->error }}</div>@endif</td>
                <td class="px-5 py-3.5 text-right space-x-1">
                    @if($log->action_url && $log->status === 'queued')
                        <a href="{{ $log->action_url }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[11px] font-semibold"><i class="fab fa-whatsapp mr-1"></i>Open WhatsApp</a>
                        <form action="{{ route('notifications.mark-sent', $log) }}" method="POST" class="inline">@csrf<button class="px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 text-[11px] font-semibold">Mark Sent</button></form>
                    @elseif($log->sent_at)
                        <span class="text-[11px] text-gray-400">{{ $log->sent_at->format('d M, h:i A') }}</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="7" class="px-5 py-8 text-center text-gray-500">No notification logs yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $notificationLogs->links() }}</div>
@endsection
