@extends('layouts.master')

@section('title', 'Shops & Branches - Tailor Management System')
@section('page_title', 'Shops & Branches')
@section('page_subtitle', 'Manage multiple shop locations, currencies, and contact details')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Shops / Branches</h1>
            <p class="text-sm text-gray-500 mt-1">Add or manage multiple tailor shops. Switch active shop anytime.</p>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('settings.shop.edit') }}" class="px-4 py-2.5 bg-gray-800 text-amber-400 rounded-lg text-sm font-semibold hover:bg-gray-900 transition">
                <i class="fas fa-sliders-h mr-1.5"></i> Home Page Settings
            </a>
            <a href="{{ route('branches.create') }}" class="px-4 py-2.5 bg-amber-600 text-white rounded-lg text-sm font-semibold hover:bg-amber-700 transition">
                <i class="fas fa-plus mr-1.5"></i> Add New Shop
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">{{ session('error') }}</div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                <tr>
                    <th class="px-5 py-3.5">Shop Name</th>
                    <th class="px-5 py-3.5">Code</th>
                    <th class="px-5 py-3.5">City / Phone</th>
                    <th class="px-5 py-3.5">Currency</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($branches as $branch)
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-4">
                        <div class="font-semibold text-gray-900">{{ $branch->name }}</div>
                        @if($branch->is_main)
                            <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-bold uppercase rounded bg-amber-100 text-amber-800">Main Branch</span>
                        @endif
                    </td>
                    <td class="px-5 py-4 font-mono text-xs text-gray-600">{{ $branch->code }}</td>
                    <td class="px-5 py-4">
                        <div class="text-gray-800">{{ $branch->city ?? '-' }}</div>
                        <div class="text-xs text-gray-500">{{ $branch->phone ?? '-' }}</div>
                    </td>
                    <td class="px-5 py-4">{{ $branch->currency }} ({{ $branch->currency_symbol }})</td>
                    <td class="px-5 py-4">
                        @if($branch->is_active)
                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-700">Active</span>
                        @else
                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-600">Inactive</span>
                        @endif
                    </td>
                    <td class="px-5 py-4 text-right space-x-2">
                        @if($branch->is_active)
                            <a href="{{ route('branch.switch', $branch) }}" class="text-xs px-2.5 py-1.5 rounded bg-gray-100 text-gray-700 hover:bg-amber-100 hover:text-amber-800">Switch</a>
                        @endif
                        <a href="{{ route('branches.edit', $branch) }}" class="text-xs px-2.5 py-1.5 rounded bg-blue-50 text-blue-600 hover:bg-blue-100">Edit</a>
                        @if(!$branch->is_main)
                            <form action="{{ route('branches.destroy', $branch) }}" method="POST" class="inline" onsubmit="return confirm('Delete this branch?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs px-2.5 py-1.5 rounded bg-red-50 text-red-600 hover:bg-red-100">Delete</button>
                            </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-5 py-8 text-center text-gray-500">No branches configured yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $branches->links() }}</div>
</div>
@endsection
