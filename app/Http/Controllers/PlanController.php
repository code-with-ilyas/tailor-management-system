<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Plan;
use App\Models\Tenant;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function index()
    {
        $plans = Plan::withCount('tenants')->orderBy('price')->get();
        $tenants = Tenant::with('plan')->orderBy('name')->get();

        return view('admin.plans.index', compact('plans', 'tenants'));
    }

    public function store(Request $request)
    {
        $validated = $this->validatePlan($request);
        $plan = Plan::create($validated);
        ActivityLog::record('create', 'plans', "Plan {$plan->name} created.");

        return back()->with('success', "Plan {$plan->name} created.");
    }

    public function update(Request $request, Plan $plan)
    {
        $validated = $this->validatePlan($request, $plan);
        $plan->update($validated);
        ActivityLog::record('update', 'plans', "Plan {$plan->name} updated.");

        return back()->with('success', "Plan {$plan->name} updated.");
    }

    public function destroy(Plan $plan)
    {
        if ($plan->tenants()->exists()) {
            return back()->with('error', 'This plan is assigned to shops and cannot be deleted. Move them to another plan first.');
        }
        $name = $plan->name;
        $plan->delete();
        ActivityLog::record('delete', 'plans', "Plan {$name} deleted.");

        return back()->with('success', "Plan {$name} deleted.");
    }

    public function assign(Request $request, Tenant $tenant)
    {
        $validated = $request->validate([
            'plan_id' => 'required|exists:plans,id',
        ]);
        $tenant->update(['plan_id' => $validated['plan_id']]);
        $plan = Plan::find($validated['plan_id']);
        ActivityLog::record('update', 'plans', "Tenant {$tenant->name} moved to plan {$plan?->name}.");

        return back()->with('success', "{$tenant->name} is now on the {$plan?->name} plan.");
    }

    private function validatePlan(Request $request, ?Plan $plan = null): array
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'price' => 'nullable|numeric|min:0',
            'branch_limit' => 'nullable|integer|min:1',
            'user_limit' => 'nullable|integer|min:1',
            'monthly_order_limit' => 'nullable|integer|min:1',
            'is_active' => 'nullable|boolean',
        ]);

        $features = [];
        foreach (array_keys(Plan::FEATURES) as $key) {
            $features[$key] = $request->boolean("features.{$key}");
        }

        return array_merge($validated, [
            'price' => $validated['price'] ?? 0,
            'features' => $features,
            'is_active' => $request->boolean('is_active', true),
        ]);
    }
}
