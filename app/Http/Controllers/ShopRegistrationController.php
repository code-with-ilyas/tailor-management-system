<?php

namespace App\Http\Controllers;

use App\Services\TenantOnboardingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class ShopRegistrationController extends Controller
{
    public function create(TenantOnboardingService $onboarding)
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.register-shop', [
            'autoApproved' => $onboarding->autoApproveEnabled(),
            'autoApprove' => $onboarding->autoApproveEnabled(),
            'trialDays' => TenantOnboardingService::TRIAL_DAYS,
            'starterPlan' => $onboarding->starterPlan(),
        ]);
    }

    public function store(Request $request, TenantOnboardingService $onboarding)
    {
        $validated = $request->validate([
            'shop_name' => 'required|string|max:255',
            'owner_name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:tenants,email|unique:users,email',
            'phone' => 'required|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'branch_name' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:500',
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if (!\App\Support\FormToken::consume($request, 'shop-register')) {
            return back()->withInput()->with('error', 'This registration was already submitted. Please log in with your new shop account.');
        }

        $result = $onboarding->register($validated);
        $tenant = $result['tenant'];
        $user = $result['user'];

        Auth::login($user);
        $request->session()->regenerate();

        if (!$result['auto_approved']) {
            return redirect()->route('subscription.locked')
                ->with('success', 'Your shop registration is received. It is waiting for approval.');
        }

        return redirect()->route('dashboard')
            ->with('success', "Welcome to Bespoke Tailor, {$tenant->name}! Your 14-day free trial has started.");
    }
}
