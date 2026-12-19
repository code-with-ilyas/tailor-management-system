@extends('layouts.master')

@section('title', 'Suppliers - ' . ($activeBranch->name ?? 'Bespoke Tailor'))
@section('page_title', 'Suppliers Management')
@section('page_subtitle', 'Manage fabric & tailoring accessory suppliers and their balances')

@section('content')
<div class="space-y-6">

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
        <h3 class="font-bold text-gray-900 mb-4">Add New Supplier</h3>
        <form action="{{ route('inventory.suppliers.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            @csrf
            <input type="text" name="name" placeholder="Supplier Name *" required class="px-3.5 py-2 border rounded-xl text-sm">
            <input type="text" name="phone" placeholder="Phone" class="px-3.5 py-2 border rounded-xl text-sm">
            <input type="email" name="email" placeholder="Email" class="px-3.5 py-2 border rounded-xl text-sm">
            <input type="text" name="address" placeholder="Address" class="px-3.5 py-2 border rounded-xl text-sm">
            <button type="submit" class="px-4 py-2.5 bg-[#141418] text-amber-400 font-bold rounded-xl text-sm">Add Supplier</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm table-wrap">
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Supplier Name</th>
                    <th class="px-5 py-3.5 col-med">Phone</th>
                    <th class="px-5 py-3.5 text-center col-low">Linked Items</th>
                    <th class="px-5 py-3.5 text-right">Balance</th>
                    <th class="px-5 py-3.5 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($suppliers as $sup)
                @php $owedPaisa = \App\Support\Money::toPaisa($sup->balance ?? 0); @endphp
                <tr>
                    <td class="px-5 py-3.5">
                        <div class="font-bold text-gray-900">{{ $sup->name }}</div>
                        <div class="text-xs text-gray-500">{{ $sup->email ?? '' }}{{ $sup->address ? ' · ' . $sup->address : '' }}</div>
                    </td>
                    <td class="px-5 py-3.5 text-gray-600 col-med">{{ $sup->phone ?? '-' }}</td>
                    <td class="px-5 py-3.5 text-center font-bold col-low">{{ $sup->items_count }}</td>
                    <td class="px-5 py-3.5 text-right">
                        @if($owedPaisa > 0)
                            <span class="font-bold text-red-600">{{ \App\Support\Money::format($sup->balance) }}</span>
                            <span class="block text-[11px] text-gray-500">to pay</span>
                        @elseif($owedPaisa < 0)
                            <span class="font-bold text-emerald-600">{{ \App\Support\Money::format(abs($sup->balance)) }}</span>
                            <span class="block text-[11px] text-gray-500">advance</span>
                        @else
                            <span class="font-bold text-gray-700">Rs 0</span>
                            <span class="block text-[11px] text-gray-500">clear</span>
                        @endif
                    </td>
                    <td class="px-5 py-3.5 text-right">
                        <button type="button" onclick="document.getElementById('pay-{{ $sup->id }}').classList.toggle('hidden')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#141418] text-amber-400 text-xs font-bold hover:bg-gray-800">
                            <i class="fas fa-money-bill-wave"></i> Pay
                        </button>
                    </td>
                </tr>
                <tr id="pay-{{ $sup->id }}" class="hidden bg-amber-50/60">
                    <td colspan="5" class="px-5 py-4">
                        <form action="{{ route('inventory.suppliers.pay', $sup) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                            @csrf
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Amount (Rs) *</label>
                                <input type="number" name="amount" step="0.01" min="0.01" required placeholder="0.00" class="w-full px-3.5 py-2 border rounded-xl text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Method *</label>
                                <select name="method" class="w-full px-3.5 py-2 border rounded-xl text-sm">
                                    <option value="cash">Cash</option>
                                    <option value="bank">Bank Transfer</option>
                                    <option value="online">Online</option>
                                    <option value="cheque">Cheque</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Date *</label>
                                <input type="date" name="paid_at" value="{{ now()->toDateString() }}" required class="w-full px-3.5 py-2 border rounded-xl text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Notes</label>
                                <input type="text" name="notes" placeholder="Optional note" class="w-full px-3.5 py-2 border rounded-xl text-sm">
                            </div>
                            <button type="submit" class="px-4 py-2.5 bg-emerald-600 text-white font-bold rounded-xl text-sm hover:bg-emerald-700">Record Payment</button>
                        </form>

                        @if($sup->payments->isNotEmpty())
                        <div class="mt-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-gray-500 mb-2">Recent Payments</p>
                            <div class="space-y-1.5">
                                @foreach($sup->payments as $pay)
                                <div class="flex flex-wrap items-center gap-2 text-xs bg-white rounded-lg border border-gray-100 px-3 py-2">
                                    <span class="font-bold text-gray-800">{{ \App\Support\Money::format($pay->amount) }}</span>
                                    <span class="text-gray-500">{{ ucfirst($pay->method) }} · {{ $pay->paid_at?->format('d M Y') }}</span>
                                    @if($pay->notes)<span class="text-gray-400">· {{ $pay->notes }}</span>@endif
                                    <span class="text-gray-400">by {{ $pay->creator?->name ?? '—' }}</span>
                                    @if(auth()->user()->hasRole(['master_admin', 'admin', 'accountant']))
                                    <form action="{{ route('inventory.supplier-payments.destroy', $pay) }}" method="POST" class="ml-auto" onsubmit="return confirm('Delete this supplier payment? The balance will be updated.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-500 hover:text-red-700 font-semibold">Delete</button>
                                    </form>
                                    @endif
                                </div>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-gray-500">No suppliers added yet. Add your first fabric supplier above.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $suppliers->links() }}</div>
</div>
@endsection
