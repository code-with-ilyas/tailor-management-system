    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm table-wrap">
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Date</th>
                    <th class="px-5 py-3.5">Staff Member</th>
                    <th class="px-5 py-3.5 col-med">Order</th>
                    <th class="px-5 py-3.5 col-low">Type</th>
                    <th class="px-5 py-3.5 col-low">Suits</th>
                    <th class="px-5 py-3.5 col-med">Status</th>
                    <th class="px-5 py-3.5 text-right">Amount</th>
                    <th class="px-5 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($payouts as $p)
                <tr>
                    <td class="px-5 py-3.5 text-gray-600">{{ $p->payout_date?->format('d M Y') }}</td>
                    <td class="px-5 py-3.5 font-semibold text-gray-900">{{ $p->user->name ?? '-' }}</td>
                    <td class="px-5 py-3.5 text-gray-600 col-med">{{ $p->order?->order_number ?? '-' }}</td>
                    <td class="px-5 py-3.5 capitalize col-low">{{ $p->payout_type }}@if($p->commission_rate)<div class="text-xs text-gray-500 normal-case">{{ \App\Support\Money::percent($p->commission_rate) }} of {{ \App\Support\Money::format($p->commission_base ?? 0) }}</div>@endif</td>
                    <td class="px-5 py-3.5 col-low">{{ $p->suits_completed }}</td>
                    <td class="px-5 py-3.5 col-med"><span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $p->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ ucfirst($p->status) }}</span></td>
                    <td class="px-5 py-3.5 text-right font-bold text-emerald-600">{{ \App\Support\Money::format($p->amount) }}</td>
                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                        @if($p->status !== 'paid')
                        <form action="{{ route('staff.payouts.mark-paid', $p) }}" method="POST" class="inline">@csrf<button type="submit" class="px-3 py-1.5 bg-emerald-600 text-white rounded-lg text-xs font-semibold">Mark Paid</button></form>
                        @if(auth()->user()->hasRole(['master_admin', 'admin', 'accountant']))
                        <form action="{{ route('staff.payouts.destroy', $p) }}" method="POST" class="inline" onsubmit="return confirm('Delete this pending payout?')">@csrf @method('DELETE')<button type="submit" class="ml-2 text-red-500 hover:text-red-700 text-xs font-semibold">Delete</button></form>
                        @endif
                        @endif
                        <a href="{{ route('staff.payouts.slip', ['payout' => $p, 'print' => 1]) }}" target="_blank" class="ml-2 text-amber-700 hover:underline text-xs font-semibold">Print Slip</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="px-5 py-8 text-center text-gray-500">No payouts found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $payouts->links() }}</div>
