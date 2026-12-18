@extends('layouts.master')

@section('title', 'Suppliers - ' . ($activeBranch->name ?? 'Bespoke Tailor'))
@section('page_title', 'Suppliers Management')
@section('page_subtitle', 'Manage fabric & tailoring accessory suppliers')

@section('content')
<div class="space-y-6">
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif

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

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Supplier Name</th>
                    <th class="px-5 py-3.5">Phone</th>
                    <th class="px-5 py-3.5">Email</th>
                    <th class="px-5 py-3.5">Address</th>
                    <th class="px-5 py-3.5 text-center">Linked Items</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($suppliers as $sup)
                <tr>
                    <td class="px-5 py-3.5 font-bold text-gray-900">{{ $sup->name }}</td>
                    <td class="px-5 py-3.5 text-gray-600">{{ $sup->phone ?? '-' }}</td>
                    <td class="px-5 py-3.5 text-gray-600">{{ $sup->email ?? '-' }}</td>
                    <td class="px-5 py-3.5 text-gray-600">{{ $sup->address ?? '-' }}</td>
                    <td class="px-5 py-3.5 text-center font-bold">{{ $sup->items_count }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-gray-500">No suppliers added yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $suppliers->links() }}</div>
</div>
@endsection
