@extends('layouts.master')

@section('title', 'Staff, Attendance & Commissions - ' . ($activeBranch->name ?? 'Bespoke Tailor'))
@section('page_title', 'Tailor & Staff Management')
@section('page_subtitle', 'Daily check-in/out attendance, completed suits & commission/salary payouts')

@section('content')
@php $currency = $activeBranch->currency_symbol ?? 'PKR'; @endphp

<div class="space-y-6">
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif

    <!-- Staff Attendance & Performance Table -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="font-bold text-gray-900">Staff Roster &amp; Today's Attendance ({{ $today }})</h3>
        </div>
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Staff Member</th>
                    <th class="px-5 py-3.5">Role &amp; Rate</th>
                    <th class="px-5 py-3.5">Suits Completed</th>
                    <th class="px-5 py-3.5">Total Paid Out</th>
                    <th class="px-5 py-3.5">Today Attendance &amp; Check-In/Out</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($staff as $member)
                @php $att = $todayAttendances->get($member->id); @endphp
                <tr>
                    <td class="px-5 py-4">
                        <div class="font-bold text-gray-900">{{ $member->name }}</div>
                        <div class="text-xs text-gray-500">{{ $member->phone ?? $member->email }}</div>
                    </td>
                    <td class="px-5 py-4 text-xs">
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 font-semibold uppercase">{{ str_replace('_', ' ', $member->role) }}</span>
                        <div class="text-gray-500 mt-1">Salary: {{ $currency }} {{ number_format($member->salary ?? 0, 0) }} | Comm: {{ $currency }} {{ number_format($member->commission_rate ?? 0, 0) }}/suit</div>
                    </td>
                    <td class="px-5 py-4 font-bold text-gray-900">{{ $member->completed_suits }}</td>
                    <td class="px-5 py-4 font-bold text-emerald-600">{{ $currency }} {{ number_format($member->total_paid_out, 0) }}</td>
                    <td class="px-5 py-4">
                        <form action="{{ route('staff.attendance') }}" method="POST" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <input type="hidden" name="user_id" value="{{ $member->id }}">
                            <select name="status" class="px-2.5 py-1.5 border border-gray-200 rounded-lg text-xs">
                                @foreach(['present' => 'Present', 'late' => 'Late', 'half_day' => 'Half Day', 'absent' => 'Absent'] as $stKey => $stLbl)
                                    <option value="{{ $stKey }}" {{ ($att->status ?? 'present') === $stKey ? 'selected' : '' }}>{{ $stLbl }}</option>
                                @endforeach
                            </select>
                            <button name="action_type" value="check_in" class="px-2.5 py-1.5 bg-emerald-600 text-white rounded-lg text-xs font-semibold">
                                In {{ $att?->check_in ? '(' . substr($att->check_in, 0, 5) . ')' : '' }}
                            </button>
                            <button name="action_type" value="check_out" class="px-2.5 py-1.5 bg-[#141418] text-amber-400 rounded-lg text-xs font-semibold">
                                Out {{ $att?->check_out ? '(' . substr($att->check_out, 0, 5) . ')' : '' }}
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-gray-500">No staff members found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $staff->links() }}</div>

    <!-- Record Salary / Commission Payout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h3 class="font-bold text-gray-900 mb-4">Record Salary / Commission Payout</h3>
            <form action="{{ route('staff.payout') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Staff Member *</label>
                    <select name="user_id" required class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                        @foreach($staff as $m)
                            <option value="{{ $m->id }}">{{ $m->name }} ({{ str_replace('_', ' ', $m->role) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Payout Type</label>
                        <select name="payout_type" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                            <option value="commission">Commission</option>
                            <option value="salary">Salary</option>
                            <option value="advance">Advance</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Suits Count</label>
                        <input type="number" name="suits_completed" value="0" min="0" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Amount ({{ $currency }}) *</label>
                        <input type="number" name="amount" step="0.01" required class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Date *</label>
                        <input type="date" name="payout_date" value="{{ $today }}" required class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Notes</label>
                    <input type="text" name="notes" class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-sm" placeholder="Optional note...">
                </div>
                <button type="submit" class="w-full py-2.5 bg-[#141418] text-amber-400 font-bold rounded-xl text-sm hover:bg-gray-900">Save Payout</button>
            </form>
        </div>

        <div class="lg:col-span-7 bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
            <div class="px-6 py-4 border-b border-gray-100 font-bold text-gray-900">Recent Payouts</div>
            <table class="w-full text-sm text-left">
                <thead>
                    <tr>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Staff</th>
                        <th class="px-5 py-3">Type</th>
                        <th class="px-5 py-3 text-right">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($recentPayouts as $p)
                    <tr>
                        <td class="px-5 py-3 text-gray-600">{{ $p->payout_date?->format('d M Y') }}</td>
                        <td class="px-5 py-3 font-semibold text-gray-900">{{ $p->user->name ?? '-' }}</td>
                        <td class="px-5 py-3 capitalize">{{ $p->payout_type }}</td>
                        <td class="px-5 py-3 text-right font-bold text-emerald-600">{{ $currency }} {{ number_format($p->amount, 0) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="px-5 py-8 text-center text-gray-500">No payouts recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
