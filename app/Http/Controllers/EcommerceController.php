<?php

namespace App\Http\Controllers;

use App\Models\Design;
use App\Models\Order;
use Illuminate\Http\Request;

class EcommerceController extends Controller
{
    /**
     * Homepage
     */
    public function home()
    {
        $tenantId = \App\Services\BranchContext::active()?->tenant_id;
        $featuredDesigns = Design::where('is_active', true)
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->orderBy('display_order')
            ->take(8)
            ->get();

        $newArrivals = Design::where('is_active', true)
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->latest()
            ->take(4)
            ->get();

        return view('ecommerce.home', compact('featuredDesigns', 'newArrivals'));
    }

    /**
     * Shop
     */
    public function shop(Request $request)
    {
        $tenantId = \App\Services\BranchContext::active()?->tenant_id;
        $designs = Design::where('is_active', true)
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId));

        if ($request->category) {
            $designs->where('category', $request->category);
        }

        if ($request->gender) {
            $designs->where('gender', $request->gender);
        }

        if ($request->search) {
            $designs->where('name', 'like', '%' . $request->search . '%');
        }

        $designs = $designs->orderBy('display_order')->paginate(12);

        $categories = Design::distinct()->pluck('category');
        $genders = Design::distinct()->pluck('gender');

        return view('ecommerce.shop', compact('designs', 'categories', 'genders'));
    }

    /**
     * Single Design
     */
    public function design($slug)
    {
        $tenantId = \App\Services\BranchContext::active()?->tenant_id;
        $design = Design::where('slug', $slug)
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->firstOrFail();

        $relatedDesigns = Design::where('category', $design->category)
            ->where('id', '!=', $design->id)
            ->take(4)
            ->get();

        return view('ecommerce.design', compact('design', 'relatedDesigns'));
    }

    /**
     * Account Dashboard
     */
    public function account()
    {
        $user = auth()->guard('customer')->user() ?? auth()->user();
        $customer = $user instanceof \App\Models\Customer
            ? $user
            : \App\Models\Customer::where('email', $user?->email)->first();

        $orders = $customer
            ? Order::where('customer_id', $customer->id)->latest()->paginate(10)
            : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10);

        $measurements = $customer?->measurements ?? collect();

        return view('ecommerce.account', compact('user', 'orders', 'measurements'));
    }

    /**
     * Track Order — requires order number + matching phone.
     * Wrong combinations get one generic message (no enumeration).
     */
    public function trackOrder(Request $request)
    {
        if ($request->isMethod('post')) {
            $validated = $request->validate([
                'order_number' => 'required|string|max:30',
                'phone' => 'required|string|max:50',
            ]);

            $order = Order::withoutGlobalScopes()
                ->with(['customer', 'items', 'statusLogs'])
                ->where('order_number', trim($validated['order_number']))
                ->first();

            $given = \App\Services\NotificationService::normalizePhone($validated['phone']);
            $matches = $order && $given && collect([
                $order->customer?->phone,
                $order->customer?->whatsapp_number,
                $order->guest_phone,
            ])->map(fn ($p) => \App\Services\NotificationService::normalizePhone($p))
              ->filter()->contains($given);

            if (!$matches) {
                return back()->withInput()->with('error', 'Order not found. Please check your order number and phone number and try again.');
            }

            return view('ecommerce.track-order', compact('order'));
        }

        return view('ecommerce.track-order');
    }

    /**
     * Subscribe
     */
    public function subscribe(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        return back()->with('success', 'Subscribed successfully!');
    }

    /**
     * Orders
     */
    public function orders()
    {
        $user = auth()->guard('customer')->user() ?? auth()->user();
        $customer = $user instanceof \App\Models\Customer
            ? $user
            : \App\Models\Customer::where('email', $user?->email)->first();

        $orders = $customer
            ? Order::where('customer_id', $customer->id)->latest()->paginate(10)
            : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10);

        return view('ecommerce.orders', compact('orders', 'user'));
    }

    /**
     * Measurements
     */
    public function measurements()
    {
        $user = auth()->guard('customer')->user();
        $customer = $user;
        $measurements = $user?->measurements ?? collect();

        return view('ecommerce.measurements', compact('measurements', 'user', 'customer'));
    }

    /**
     * Profile
     */
    public function profile()
    {
        $user = auth()->guard('customer')->user();

        return view('ecommerce.profile', compact('user'));
    }

    /**
     * Update Profile
     */
    public function updateProfile(Request $request)
    {
        $user = auth()->guard('customer')->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        $user->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'address' => $validated['address'] ?? $user->address,
            'city' => $validated['city'] ?? $user->city,
        ]);

        if (!empty($validated['password'])) {
            $user->update(['password' => $validated['password']]); // hashed cast
        }

        return redirect()->route('ecommerce.profile')
            ->with('success', 'Profile updated successfully!');
    }

    // ========== CUSTOMER AUTH (customer guard) ==========

    public function loginForm()
    {
        if (auth()->guard('customer')->check()) {
            return redirect()->route('ecommerce.account');
        }
        return view('ecommerce.login');
    }

    public function registerForm()
    {
        if (auth()->guard('customer')->check()) {
            return redirect()->route('ecommerce.account');
        }
        return view('ecommerce.register');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $branch = \App\Services\BranchContext::active();
        $customer = \App\Models\Customer::withoutGlobalScopes()
            ->where('email', $credentials['email'])
            ->when($branch?->tenant_id, fn ($q) => $q->where('tenant_id', $branch->tenant_id))
            ->first();

        if (!$customer || !$customer->password
            || !\Illuminate\Support\Facades\Hash::check($credentials['password'], $customer->password)) {
            return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
        }

        if (!$customer->is_active) {
            return back()->withErrors(['email' => 'Your account is inactive. Please contact the shop.'])->onlyInput('email');
        }

        auth()->guard('customer')->login($customer);
        $request->session()->regenerate();

        return redirect()->intended(route('ecommerce.account'))
            ->with('success', 'Welcome back, ' . $customer->name . '!');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $branch = \App\Services\BranchContext::active();

        $existing = \App\Models\Customer::withoutGlobalScopes()
            ->where('email', $validated['email'])
            ->when($branch?->tenant_id, fn ($q) => $q->where('tenant_id', $branch->tenant_id))
            ->first();

        if ($existing && $existing->password) {
            return back()->withErrors(['email' => 'An account with this email already exists. Please log in.'])->onlyInput('email');
        }

        // Claim a previous guest record instead of duplicating it.
        $customer = $existing ?: new \App\Models\Customer();
        $customer->fill([
            'tenant_id' => $branch?->tenant_id,
            'branch_id' => $branch?->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => $validated['password'],
            'is_active' => true,
        ])->save();

        auth()->guard('customer')->login($customer);
        $request->session()->regenerate();

        return redirect()->route('ecommerce.account')
            ->with('success', 'Account created. Welcome to Bespoke Tailor!');
    }

    public function logout(Request $request)
    {
        auth()->guard('customer')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('ecommerce.home')->with('success', 'You have been logged out.');
    }
}
