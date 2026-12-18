<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BranchController extends Controller
{
    public function index()
    {
        $branches = Branch::orderBy('display_order')->orderBy('id')->paginate(15);

        return view('branches.index', compact('branches'));
    }

    public function create()
    {
        return view('branches.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:20|unique:branches,code',
            'tagline' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'phone' => 'nullable|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'currency' => 'required|string|max:10',
            'currency_symbol' => 'required|string|max:10',
            'opening_hours' => 'nullable|string|max:255',
            'map_url' => 'nullable|url|max:255',
            'tenant_id' => 'nullable|integer|exists:tenants,id',
            'display_order' => 'nullable|integer|min:0',
            'is_main' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['slug'] = Str::slug($validated['name']);
        if (Branch::where('slug', $validated['slug'])->exists()) {
            $validated['slug'] .= '-' . uniqid();
        }
        $validated['code'] = $validated['code'] ?? strtoupper(Str::random(5));
        $validated['is_main'] = $request->boolean('is_main');
        $validated['is_active'] = $request->boolean('is_active', true);

        $validated['tenant_id'] = $validated['tenant_id']
            ?? \App\Services\TenantContext::active()?->id
            ?? \App\Models\Tenant::orderBy('id')->value('id');

        // Plan branch limit enforcement.
        $tenant = $validated['tenant_id'] ? \App\Models\Tenant::find($validated['tenant_id']) : null;
        if ($tenant && !$tenant->canAddBranch()) {
            return back()->withInput()->with('error', "Branch limit reached for {$tenant->name} ({$tenant->plan?->name} plan). Please upgrade the plan to add more branches.");
        }

        if ($validated['is_main']) {
            Branch::withoutGlobalScopes()
                ->where('tenant_id', $validated['tenant_id'])
                ->where('is_main', true)->update(['is_main' => false]);
        }

        Branch::create($validated);

        return redirect()->route('branches.index')->with('success', 'Shop branch created successfully.');
    }

    public function edit(Branch $branch)
    {
        return view('branches.edit', compact('branch'));
    }

    public function update(Request $request, Branch $branch)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:20|unique:branches,code,' . $branch->id,
            'tagline' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'phone' => 'nullable|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'currency' => 'required|string|max:10',
            'currency_symbol' => 'required|string|max:10',
            'opening_hours' => 'nullable|string|max:255',
            'map_url' => 'nullable|url|max:255',
            'tenant_id' => 'nullable|integer|exists:tenants,id',
            'display_order' => 'nullable|integer|min:0',
            'is_main' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_main'] = $request->boolean('is_main');
        $validated['is_active'] = $request->boolean('is_active');

        if ($validated['is_main']) {
            Branch::where('id', '!=', $branch->id)->where('is_main', true)->update(['is_main' => false]);
        }

        $branch->update($validated);

        return redirect()->route('branches.index')->with('success', 'Shop branch updated successfully.');
    }

    public function destroy(Branch $branch)
    {
        if ($branch->is_main) {
            return back()->with('error', 'Cannot delete the main shop branch.');
        }

        $branch->delete();

        return redirect()->route('branches.index')->with('success', 'Shop branch deleted.');
    }
}
