<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Services\NotificationService;
use App\Services\StorefrontContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class EcommerceController extends Controller
{
    public function home()
    {
        $featuredDesigns = StorefrontContext::designsQuery()
            ->orderBy('display_order')
            ->take(8)
            ->get();

        $newArrivals = StorefrontContext::designsQuery()
            ->latest()
            ->take(4)
            ->get();

        return view('ecommerce.home', compact('featuredDesigns', 'newArrivals'));
    }

    public function shop(Request $request)
    {
        $designs = StorefrontContext::designsQuery()
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
            ->when($request->filled('gender'), fn ($q) => $q->where('gender', $request->gender))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = trim((string) $request->search);
                $q->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', "%{$term}%")
                        ->orWhere('category', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%");
                });
            })
            ->orderBy('display_order')
            ->paginate(12)
            ->withQueryString();

        $categories = StorefrontContext::designsQuery()
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');
        $genders = StorefrontContext::designsQuery()
            ->whereNotNull('gender')
            ->distinct()
            ->orderBy('gender')
            ->pluck('gender');

        return view('ecommerce.shop', compact('designs', 'categories', 'genders'));
    }

    public function design(Request $request)
    {
        // Read the slug by route-parameter name: on /shop/{tenantSlug}/...
        // routes a positional $slug argument receives the tenant slug.
        $design = StorefrontContext::designsQuery()
            ->where('slug', $request->route('slug'))
            ->firstOrFail();

        $relatedDesigns = StorefrontContext::designsQuery()
            ->where('category', $design->category)
            ->where('id', '!=', $design->id)
            ->orderBy('display_order')
            ->take(4)
            ->get();

        return view('ecommerce.design', compact('design', 'relatedDesigns'));
    }

    public function account()
    {
        $user = StorefrontContext::customer();
        $orders = $this->customerOrders($user)->paginate(10);
        $measurements = $user
            ? $user->measurements()->withoutGlobalScopes()->where('tenant_id', $user->tenant_id)->latest()->get()
            : collect();

        return view('ecommerce.account', compact('user', 'orders', 'measurements'));
    }

    /** Tracking is scoped to this shop and still requires the matching phone. */
    public function trackOrder(Request $request)
    {
        if ($request->isMethod('post')) {
            $validated = $request->validate([
                'order_number' => 'required|string|max:30',
                'phone' => 'required|string|max:50',
            ]);

            $tenant = StorefrontContext::tenant();
            $order = Order::withoutGlobalScopes()
                ->with(['customer', 'items', 'statusLogs', 'branch', 'tenant'])
                ->when($tenant, fn ($q) => $q->where('tenant_id', $tenant->id))
                ->where('order_number', trim($validated['order_number']))
                ->first();

            $given = NotificationService::normalizePhone($validated['phone']);
            $matches = $order && $given && collect([
                $order->customer?->phone,
                $order->customer?->whatsapp_number,
                $order->guest_phone,
            ])->map(fn ($p) => NotificationService::normalizePhone($p))
              ->filter()->contains($given);

            if (!$matches) {
                return back()->withInput()->with('error', 'Order not found. Please check your order number and phone number and try again.');
            }

            return view('ecommerce.track-order', compact('order'));
        }

        return view('ecommerce.track-order');
    }

    public function subscribe(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255',
            'source' => 'nullable|string|max:50',
        ]);

        $tenant = StorefrontContext::tenant();
        $branch = StorefrontContext::branch();
        $email = strtolower(trim($validated['email']));

        $subscriber = NewsletterSubscriber::withoutGlobalScopes()
            ->when($tenant, fn ($q) => $q->where('tenant_id', $tenant->id), fn ($q) => $q->whereNull('tenant_id'))
            ->where('email', $email)
            ->first();

        if ($subscriber) {
            $subscriber->forceFill([
                'branch_id' => $branch?->id ?? $subscriber->branch_id,
                'source' => $validated['source'] ?? $subscriber->source ?? 'storefront',
                'subscribed_at' => $subscriber->subscribed_at ?: now(),
            ])->save();
        } else {
            NewsletterSubscriber::create([
                'tenant_id' => $tenant?->id,
                'branch_id' => $branch?->id,
                'email' => $email,
                'source' => $validated['source'] ?? 'storefront',
                'subscribed_at' => now(),
            ]);
        }

        return back()->with('success', 'Subscribed successfully!');
    }

    public function orders()
    {
        $user = StorefrontContext::customer();
        $orders = $this->customerOrders($user)->paginate(10);

        return view('ecommerce.orders', compact('orders', 'user'));
    }

    public function measurements()
    {
        $user = StorefrontContext::customer();
        $customer = $user;
        $measurements = $user
            ? $user->measurements()->withoutGlobalScopes()->where('tenant_id', $user->tenant_id)->latest()->get()
            : collect();

        return view('ecommerce.measurements', compact('measurements', 'user', 'customer'));
    }

    public function profile()
    {
        $user = StorefrontContext::customer();

        return view('ecommerce.profile', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = StorefrontContext::customer();
        abort_unless($user, 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:50',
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
            $user->update(['password' => $validated['password']]);
        }

        return redirect()->to(storefront_route('profile'))
            ->with('success', 'Profile updated successfully!');
    }

    public function loginForm()
    {
        if (StorefrontContext::customer()) {
            return redirect()->to(storefront_route('account'));
        }

        return view('ecommerce.login');
    }

    public function registerForm()
    {
        if (StorefrontContext::customer()) {
            return redirect()->to(storefront_route('account'));
        }

        return view('ecommerce.register');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email|max:255',
            'password' => 'required|string',
        ]);

        $tenant = StorefrontContext::tenant();
        $customer = Customer::withoutGlobalScopes()
            ->where('email', strtolower(trim($credentials['email'])))
            ->when($tenant, fn ($q) => $q->where('tenant_id', $tenant->id), fn ($q) => $q->whereNull('tenant_id'))
            ->first();

        if (!$customer || !$customer->password
            || !Hash::check($credentials['password'], $customer->password)) {
            return back()->withErrors(['email' => 'These credentials do not match our records for this shop.'])->onlyInput('email');
        }

        if (!$customer->is_active) {
            return back()->withErrors(['email' => 'Your account is inactive. Please contact the shop.'])->onlyInput('email');
        }

        auth()->guard('customer')->login($customer);
        $request->session()->regenerate();

        return redirect()->to(storefront_route('account'))
            ->with('success', 'Welcome back, ' . $customer->name . '!');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:50',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $tenant = StorefrontContext::tenant();
        $branch = StorefrontContext::branch();
        $email = strtolower(trim($validated['email']));

        $existing = Customer::withoutGlobalScopes()
            ->where('email', $email)
            ->when($tenant, fn ($q) => $q->where('tenant_id', $tenant->id), fn ($q) => $q->whereNull('tenant_id'))
            ->first();

        if ($existing && $existing->password) {
            return back()->withErrors(['email' => 'An account with this email already exists in this shop. Please log in.'])->onlyInput('email');
        }

        if ($existing) {
            $existingPhone = NotificationService::normalizePhone($existing->phone);
            $givenPhone = NotificationService::normalizePhone($validated['phone']);
            if ($existingPhone && $givenPhone && $existingPhone !== $givenPhone) {
                return back()->withErrors([
                    'phone' => 'This email is linked to a guest record with a different phone number in this shop. Please use the phone number from your order or contact the shop.',
                ])->onlyInput('name', 'email', 'phone');
            }
        }

        $customer = $existing ?: new Customer();
        $customer->fill([
            'tenant_id' => $tenant?->id,
            'branch_id' => $existing?->branch_id ?: $branch?->id,
            'name' => $validated['name'],
            'email' => $email,
            'phone' => $validated['phone'],
            'password' => $validated['password'],
            'is_active' => true,
        ])->save();

        auth()->guard('customer')->login($customer);
        $request->session()->regenerate();

        return redirect()->to(storefront_route('account'))
            ->with('success', 'Account created. Welcome to ' . ($tenant?->name ?? 'Bespoke Tailor') . '!');
    }

    public function logout(Request $request)
    {
        auth()->guard('customer')->logout();
        $request->session()->regenerateToken();

        return redirect()->to(storefront_route('home'))->with('success', 'You have been logged out.');
    }

    private function customerOrders(?Customer $customer)
    {
        if (!$customer) {
            return Order::withoutGlobalScopes()->whereRaw('1 = 0')->latest();
        }

        return Order::withoutGlobalScopes()
            ->where('tenant_id', $customer->tenant_id)
            ->where('customer_id', $customer->id)
            ->with(['items', 'branch'])
            ->latest();
    }
}
