@extends('layouts.master')

@section('title', 'Activity Log - Bespoke Tailor')
@section('page_title', 'Activity Log')
@section('page_subtitle', 'Every important action — orders, payments, users, settings, logins')

@section('content')
<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <form method="GET" action="{{ route('activity.index') }}" class="px-6 py-4 border-b border-gray-100 flex flex-wrap gap-2 items-center">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search description..." class="px-3 py-2 border border-gray-200 rounded-lg text-sm flex-1 min-w-[180px]">
        <select name="module" class="rounded-lg border-gray-300 text-sm">
            <option value="">All modules</option>
            @foreach($modules as $m)
                <option value="{{ $m }}" {{ request('module') === $m ? 'selected' : '' }}>{{ ucfirst($m) }}</option>
            @endforeach
        </select>
        <select name="action" class="rounded-lg border-gray-300 text-sm">
            <option value="">All actions</option>
            @foreach($actions as $a)
                <option value="{{ $a }}" {{ request('action') === $a ? 'selected' : '' }}>{{ ucfirst($a) }}</option>
            @endforeach
        </select>
        <input type="date" name="from_date" value="{{ request('from_date') }}" class="rounded-lg border-gray-300 text-sm">
        <input type="date" name="to_date" value="{{ request('to_date') }}" class="rounded-lg border-gray-300 text-sm">
        <button class="px-4 py-2 bg-[#141418] text-amber-400 rounded-lg text-sm font-semibold">Filter</button>
    </form>
    <div class="table-wrap">
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3">Time</th>
                    <th class="px-5 py-3">User</th>
                    @if(auth()->user()?->isMasterAdmin())<th class="px-5 py-3 col-med">Shop</th>@endif
                    <th class="px-5 py-3">Module / Action</th>
                    <th class="px-5 py-3 col-low">Description</th>
                    <th class="px-5 py-3 col-low">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($logs as $log)
                <tr>
                    <td class="px-5 py-3 text-xs text-gray-500 whitespace-nowrap">{{ $log->created_at->format('d M Y, h:i A') }}</td>
                    <td class="px-5 py-3 text-xs font-semibold text-gray-900">{{ $log->user->name ?? 'System' }}</td>
                    @if(auth()->user()?->isMasterAdmin())<td class="px-5 py-3 text-xs text-gray-600 col-med">{{ $log->tenant->name ?? '—' }}</td>@endif
                    <td class="px-5 py-3 text-xs"><span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 font-semibold">{{ $log->module }}</span> • {{ $log->action }}</td>
                    <td class="px-5 py-3 text-xs text-gray-700 col-low cell-truncate">{{ $log->description }}</td>
                    <td class="px-5 py-3 text-xs font-mono text-gray-500 col-low">{{ $log->ip_address ?? '-' }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-5 py-8 text-center text-gray-500">No activity recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
