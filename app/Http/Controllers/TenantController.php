<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TenantController extends Controller
{
    public function dashboard()
    {
        $totalTenants = Tenant::count();
        $activeTenants = Tenant::where('status', 'active')->count();
        $suspendedTenants = Tenant::where('status', 'suspended')->count();
        $totalBranches = Branch::count();
        $totalOrders = DB::table('orders')->count();

        $expiringAlerts = Tenant::where('subscription_type', 'expiring')
            ->whereNotNull('subscription_ends_at')
            ->whereDate('subscription_ends_at', '<=', now()->addDays(7))
            ->orderBy('subscription_ends_at')
            ->get();

        $recentTenants = Tenant::withCount('branches')->latest()->take(8)->get();

        return view('admin.dashboard', compact(
            'totalTenants',
            'activeTenants',
            'suspendedTenants',
            'totalBranches',
            'totalOrders',
            'expiringAlerts',
            'recentTenants'
        ));
    }

    public function index()
    {
        $tenants = Tenant::withCount('branches')->with('users')->latest()->paginate(15);

        return view('admin.tenants.index', compact('tenants'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'owner_name' => 'required|string|max:255',
            'email' => 'required|email|unique:tenants,email|unique:users,email',
            'phone' => 'nullable|string|max:50',
            'password' => 'required|string|min:6',
            'shop_mode' => 'required|in:single,multiple',
            'branch_limit' => 'nullable|integer|min:1',
            'plan_id' => 'nullable|exists:plans,id',
            'subscription_type' => 'required|in:lifetime,expiring',
            'subscription_ends_at' => 'nullable|date',
            'initial_branch_name' => 'required|string|max:255',
            'initial_branch_city' => 'nullable|string|max:100',
            'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        DB::transaction(function () use ($request, $validated) {
            $branchLimit = $validated['shop_mode'] === 'single'
                ? 1
                : ($validated['branch_limit'] ?? null);

            $features = [];
            foreach (['orders', 'tracking', 'measurements', 'designs', 'payments', 'reports', 'ecommerce'] as $f) {
                $features[$f] = $request->boolean("features.{$f}");
            }

            $plan = !empty($validated['plan_id'])
                ? \App\Models\Plan::find($validated['plan_id'])
                : \App\Models\Plan::where('slug', 'starter')->first();

            $tenant = Tenant::create([
                'name' => $validated['name'],
                'owner_name' => $validated['owner_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'shop_mode' => $validated['shop_mode'],
                'branch_limit' => $branchLimit,
                'plan_id' => $plan?->id,
                'status' => 'active',
                'subscription_type' => $validated['subscription_type'],
                'subscription_ends_at' => $validated['subscription_type'] === 'expiring' ? ($validated['subscription_ends_at'] ?? now()->addMonth()) : null,
                'grace_days' => 7,
                'features' => $features,
            ]);

            $branch = Branch::create([
                'tenant_id' => $tenant->id,
                'name' => $validated['initial_branch_name'],
                'slug' => Str::slug($validated['initial_branch_name'] . '-' . $tenant->id),
                'code' => strtoupper(Str::random(5)),
                'city' => $validated['initial_branch_city'] ?? 'Lahore',
                'country' => 'Pakistan',
                'currency' => 'PKR',
                'currency_symbol' => 'Rs.',
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'],
                'is_main' => false,
                'is_active' => true,
            ]);

            $photoFilename = null;
            if ($request->hasFile('profile_photo')) {
                $uploadDir = public_path('uploads/profiles');
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $file = $request->file('profile_photo');
                $photoFilename = 'owner_' . $tenant->id . '_' . time() . '.' . $file->getClientOriginalExtension();
                $file->move($uploadDir, $photoFilename);
            }

            User::create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'current_branch_id' => $branch->id,
                'name' => $validated['owner_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($validated['password']),
                'role' => User::ROLE_ADMIN,
                'profile_image' => $photoFilename,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
        });

        return back()->with('success', 'Client Tenant, Initial Shop & Owner Account created successfully!');
    }

    public function updateMode(Request $request, Tenant $tenant)
    {
        $validated = $request->validate([
            'shop_mode' => 'required|in:single,multiple',
            'branch_limit' => 'nullable|integer|min:1',
        ]);

        $tenant->update([
            'shop_mode' => $validated['shop_mode'],
            'branch_limit' => $validated['shop_mode'] === 'single' ? 1 : ($validated['branch_limit'] ?: null),
        ]);

        return back()->with('success', "Updated shop mode & limit for {$tenant->name}.");
    }

    public function toggleStatus(Tenant $tenant)
    {
        $tenant->update([
            'status' => $tenant->status === 'active' ? 'suspended' : 'active',
        ]);

        return back()->with('success', "{$tenant->name} is now {$tenant->status}.");
    }

    public function renew(Request $request, Tenant $tenant)
    {
        $days = (int) $request->input('days', 30);
        if ($request->input('type') === 'lifetime') {
            $tenant->update([
                'subscription_type' => 'lifetime',
                'subscription_ends_at' => null,
            ]);
        } else {
            $base = $tenant->subscription_ends_at && $tenant->subscription_ends_at->isFuture()
                ? $tenant->subscription_ends_at
                : now();
            $tenant->update([
                'subscription_type' => 'expiring',
                'subscription_ends_at' => $base->copy()->addDays($days),
            ]);
        }

        return back()->with('success', "Subscription updated for {$tenant->name}.");
    }

    public function backup()
    {
        $payload = [
            'exported_at' => now()->toIso8601String(),
            'app' => config('app.name', 'Bespoke Tailor'),
            'tenants' => Tenant::with('branches')->get(),
            'site_settings' => DB::table('site_settings')->get(),
            'users_count' => DB::table('users')->count(),
            'customers_count' => DB::table('customers')->count(),
            'orders_count' => DB::table('orders')->count(),
            'payments_total' => DB::table('payments')->sum('amount'),
        ];

        $filename = 'bespoke-tailor-backup-' . now()->format('Y-m-d_His') . '.json';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT);
        }, $filename, ['Content-Type' => 'application/json']);
    }
}
