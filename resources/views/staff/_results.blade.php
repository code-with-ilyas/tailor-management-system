    <!-- Staff Attendance & Performance Table -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm table-wrap">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="font-bold text-gray-900">Staff Roster &amp; Today's Attendance ({{ $today }})</h3>
        </div>
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Staff Member</th>
                    <th class="px-5 py-3.5">Role &amp; Rate</th>
                    <th class="px-5 py-3.5 col-med">Suits Completed</th>
                    <th class="px-5 py-3.5 col-low">Paid Out</th>
                    <th class="px-5 py-3.5">Pending Commission</th>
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
                        <div class="text-gray-500 mt-1">Salary: {{ \App\Support\Money::format($member->salary ?? 0) }}</div>
                        <form action="{{ route('staff.commission.update', $member) }}" method="POST" class="mt-2 flex items-center gap-1.5">
                            @csrf
                            <label class="text-[11px] font-semibold text-gray-500">Commission %</label>
                            <input type="number" name="commission_rate" value="{{ rtrim(rtrim(number_format($member->commission_rate ?? 0, 2, '.', ''), '0'), '.') }}" min="0" max="100" step="0.01" class="w-20 px-2 py-1 border border-gray-200 rounded-lg text-xs">
                            <button type="submit" class="px-2 py-1 bg-[#141418] text-amber-400 rounded-lg text-xs font-semibold">Save</button>
                        </form>
                    </td>
                    <td class="px-5 py-4 font-bold text-gray-900 col-med">{{ $member->completed_suits }}</td>
                    <td class="px-5 py-4 font-bold text-emerald-600 col-low">{{ \App\Support\Money::format($member->total_paid_out) }}</td>
                    <td class="px-5 py-4 font-bold text-amber-700">{{ \App\Support\Money::format($member->pending_commission ?? 0) }}</td>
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
                <tr><td colspan="6" class="px-5 py-8 text-center text-gray-500">No staff members found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $staff->links() }}</div>
