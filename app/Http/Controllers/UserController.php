<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::with('branch')->withCount('orders');

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        $users = $query->latest()->paginate(15)->withQueryString();
        $branches = Branch::active()->get();

        return view('users.index', compact('users', 'branches'));
    }

    public function create(): View
    {
        $branches = Branch::active()->get();
        $roles = User::assignableRolesFor(auth()->user());

        return view('users.create', compact('branches', 'roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = auth()->user();

        // Plan user limit (master admin exempt).
        if (!$actor->isMasterAdmin() && $actor->tenant_id) {
            $tenant = \App\Models\Tenant::find($actor->tenant_id);
            if ($tenant && !$tenant->canAddUser()) {
                return back()->withInput()->with('error', 'User limit reached for your plan. Please upgrade to add more staff.');
            }
        }

        $validated = $this->validateUser($request, $actor);

        $validated['password'] = Hash::make($validated['password']);
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['tenant_id'] = $this->resolveTenantId($actor, $validated);
        $validated['current_branch_id'] = $validated['branch_id'] ?? null;

        $user = User::create($validated);
        \App\Models\ActivityLog::record('create', 'users', "User {$user->name} ({$user->role}) created.");

        return redirect()->route('users.index')->with('success', 'User / Staff account created and assigned to shop!');
    }

    public function show(User $user): View
    {
        $this->guardTarget($user);
        $user->load(['branch', 'orders', 'payments', 'statusLogs.order']);

        return view('users.show', compact('user'));
    }

    public function edit(User $user): View
    {
        $this->guardTarget($user);
        $branches = Branch::active()->get();
        $roles = User::assignableRolesFor(auth()->user());

        return view('users.edit', compact('user', 'branches', 'roles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $actor = auth()->user();
        $this->guardTarget($user);
        $validated = $this->validateUser($request, $actor, $user);

        if ($user->isMasterAdmin() && $this->isLastMasterAdmin($user)
            && ($validated['role'] !== User::ROLE_MASTER_ADMIN || !$request->boolean('is_active', true))) {
            throw ValidationException::withMessages([
                'role' => 'The last Master Admin account cannot be demoted or deactivated.',
            ]);
        }

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $validated['is_active'] = $request->boolean('is_active');
        $validated['tenant_id'] = $this->resolveTenantId($actor, $validated, $user);
        $validated['current_branch_id'] = $validated['branch_id'] ?? $user->current_branch_id;

        $user->update($validated);
        \App\Models\ActivityLog::record('update', 'users', "User {$user->name} ({$user->role}) updated.");

        return redirect()->route('users.index')->with('success', 'User / Staff account updated successfully!');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->guardTarget($user);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->isMasterAdmin() && $this->isLastMasterAdmin($user)) {
            return back()->with('error', 'The last Master Admin account cannot be deleted.');
        }

        $name = $user->name;
        $user->delete();
        \App\Models\ActivityLog::record('delete', 'users', "User {$name} deleted.");

        return redirect()->route('users.index')->with('success', 'User deleted successfully!');
    }

    /** A tenant admin can never view or modify a master admin account. */
    private function guardTarget(User $user): void
    {
        if ($user->isMasterAdmin() && !auth()->user()->isMasterAdmin()) {
            abort(403, 'You cannot manage a Master Admin account.');
        }
    }

    private function isLastMasterAdmin(User $user): bool
    {
        return User::withoutGlobalScopes()
            ->where('role', User::ROLE_MASTER_ADMIN)
            ->where('id', '!=', $user->id)
            ->doesntExist();
    }

    private function validateUser(Request $request, User $actor, ?User $existing = null): array
    {
        $allowedRoles = array_keys(User::assignableRolesFor($actor));

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($existing?->id)],
            'phone' => 'nullable|string|max:50',
            'role' => ['required', Rule::in($allowedRoles)],
            'branch_id' => 'nullable|integer',
            'specialty' => 'nullable|string|max:255',
            'salary' => 'nullable|numeric|min:0',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'password' => [$existing ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ]);

        // Branch must be visible to the actor (tenant-scoped query).
        if (!empty($validated['branch_id']) && !Branch::where('id', $validated['branch_id'])->exists()) {
            throw ValidationException::withMessages([
                'branch_id' => 'The selected branch is not available.',
            ]);
        }

        return $validated;
    }

    /**
     * Tenant admins always create inside their own tenant. Master admin
     * derives the tenant from the chosen branch (master_admin accounts
     * themselves stay tenant-less).
     */
    private function resolveTenantId(User $actor, array $validated, ?User $existing = null): ?int
    {
        if (($validated['role'] ?? null) === User::ROLE_MASTER_ADMIN) {
            return null;
        }

        if (!$actor->isMasterAdmin()) {
            return $actor->tenant_id;
        }

        if (!empty($validated['branch_id'])) {
            $branch = Branch::withoutGlobalScopes()->find($validated['branch_id']);
            return $branch?->tenant_id ?? $existing?->tenant_id;
        }

        return $existing?->tenant_id;
    }
}
