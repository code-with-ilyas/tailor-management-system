@extends('layouts.master')

@section('title', 'Security, Audit Logs & Backups - ' . ($activeBranch->name ?? 'Bespoke Tailor'))
@section('page_title', 'Security, Audit Logs & Backups')
@section('page_subtitle', 'Monitor user activity logs and manage scheduled/manual database backups')

@section('content')
<div class="space-y-6">
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif

    <!-- Backup Controls -->
    <div class="bg-[#141418] text-white rounded-2xl p-6 border border-amber-500/20 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-widest text-amber-400">Database Protection</span>
            <h2 class="text-xl font-bold mt-0.5">Scheduled &amp; One-Click Backups</h2>
            <p class="text-xs text-gray-400 mt-1">Daily automatic backup runs at 02:00 AM via Laravel Scheduler (`php artisan db:backup`). Newest 7 backups are kept; password hashes are never included.</p>
        </div>
        <div class="flex gap-2">
        <a href="{{ route('admin.security.safe-export') }}" class="px-5 py-2.5 rounded-xl bg-white/10 text-amber-300 font-bold text-xs hover:bg-white/20 transition"><i class="fas fa-file-export mr-1.5"></i> Safe Export (no passwords)</a>
        <form action="{{ route('admin.security.backup.create') }}" method="POST">
            @csrf
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-amber-600 text-[#141418] font-bold text-xs hover:from-amber-400 hover:to-amber-500 transition shadow">
                <i class="fas fa-database mr-1.5"></i> Create Backup Now
            </button>
        </form>
        </div>
    </div>

    <!-- Available Backups -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
        <div class="px-6 py-4 border-b border-gray-100 font-bold text-gray-900">Saved Database Snapshots</div>
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3">Backup File</th>
                    <th class="px-5 py-3">Size</th>
                    <th class="px-5 py-3">Created</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($backups as $b)
                <tr>
                    <td class="px-5 py-3.5 font-mono text-xs text-gray-800">{{ $b->name }}</td>
                    <td class="px-5 py-3.5 text-gray-600">{{ $b->size_kb }} KB</td>
                    <td class="px-5 py-3.5 text-gray-600">{{ $b->modified }}</td>
                    <td class="px-5 py-3.5 text-right">
                        <a href="{{ route('admin.security.backup.download', $b->name) }}" class="px-3 py-1.5 rounded-lg bg-[#141418] text-amber-400 text-xs font-semibold">
                            <i class="fas fa-download mr-1"></i> Download
                        </a>
                        <details class="inline-block text-left align-middle">
                            <summary class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-semibold cursor-pointer list-none">Restore</summary>
                            <form action="{{ route('admin.security.backup.restore', $b->name) }}" method="POST" class="mt-2 p-3 bg-red-50 rounded-xl border border-red-200 w-72 space-y-2">
                                @csrf
                                <p class="text-[11px] text-red-700">Restore REPLACES all current data with this backup. Admin passwords will come from .env; other users must reset their password.</p>
                                <label class="flex items-start gap-2 text-[11px] text-red-800"><input type="checkbox" name="confirm_restore" value="1" class="mt-0.5"> I understand — restore this backup now.</label>
                                <button class="w-full px-3 py-1.5 rounded-lg bg-red-600 text-white text-xs font-semibold">Restore Now</button>
                            </form>
                        </details>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" class="px-5 py-8 text-center text-gray-500">No backups created yet. Click "Create Backup Now" above.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Audit / Activity Logs -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
        <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h3 class="font-bold text-gray-900">User Activity &amp; Audit Logs</h3>
            <form method="GET" action="{{ route('admin.security.index') }}" class="flex gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search logs..." class="px-3 py-1.5 border border-gray-200 rounded-lg text-xs">
                <button type="submit" class="px-3 py-1.5 bg-[#141418] text-amber-400 rounded-lg text-xs font-semibold">Filter</button>
            </form>
        </div>
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3">Time</th>
                    <th class="px-5 py-3">User</th>
                    <th class="px-5 py-3">Module / Action</th>
                    <th class="px-5 py-3">Description</th>
                    <th class="px-5 py-3">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($logs as $log)
                <tr>
                    <td class="px-5 py-3 text-xs text-gray-500">{{ $log->created_at->format('d M Y, h:i A') }}</td>
                    <td class="px-5 py-3 text-xs font-semibold text-gray-900">{{ $log->user->name ?? 'System' }}</td>
                    <td class="px-5 py-3 text-xs"><span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 font-semibold">{{ $log->module }}</span> • {{ $log->action }}</td>
                    <td class="px-5 py-3 text-xs text-gray-700">{{ $log->description }}</td>
                    <td class="px-5 py-3 text-xs font-mono text-gray-500">{{ $log->ip_address ?? '-' }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-gray-500">No activity logs recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $logs->links() }}</div>
</div>
@endsection
