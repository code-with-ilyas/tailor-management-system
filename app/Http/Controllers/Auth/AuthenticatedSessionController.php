<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        // Get the authenticated user
        $user = Auth::user();
        \App\Models\ActivityLog::record('login', 'auth', "{$user->name} ({$user->role}) logged in.");

        // Redirect based on role
        if ($user->isMasterAdmin()) {
            $user->update(['last_login_at' => now()]);
            return redirect()->intended(route('admin.dashboard'));
        }

        if (!$user->isCustomer()) {
            $user->update(['last_login_at' => now()]);
            return redirect()->intended(route('dashboard'));
        }

        // Customers go to home page
        return redirect()->intended(route('home'));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function authenticated(Request $request, $user)
    {
        $user->update(['last_login_at' => now()]);
    }
}
