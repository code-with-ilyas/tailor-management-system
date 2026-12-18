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
        $featuredDesigns = Design::where('is_active', true)
            ->orderBy('display_order')
            ->take(8)
            ->get();

        $newArrivals = Design::where('is_active', true)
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
        $designs = Design::where('is_active', true);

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
        $design = Design::where('slug', $slug)->firstOrFail();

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
     * Track Order
     */
    public function trackOrder(Request $request)
    {
        if ($request->order_number) {
            $order = Order::where('order_number', $request->order_number)
                ->first();

            if ($order) {
                return view('ecommerce.track-order', compact('order'));
            } else {
                return back()->with('error', 'Order not found!');
            }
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
        $user = auth()->user();
        $measurements = $user->measurements ?? [];

        return view('ecommerce.measurements', compact('measurements', 'user'));
    }

    /**
     * Profile
     */
    public function profile()
    {
        $user = auth()->user();

        return view('ecommerce.profile', compact('user'));
    }

    /**
     * Update Profile
     */
    public function updateProfile(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
        ]);

        $user->update([
            'name' => $request->name,
            'phone' => $request->phone,
        ]);

        if ($request->password) {
            $request->validate([
                'password' => 'min:6|confirmed',
            ]);

            $user->update([
                'password' => bcrypt($request->password),
            ]);
        }

        return redirect()->route('ecommerce.profile')
            ->with('success', 'Profile updated successfully!');
    }

    // ========== ADD THESE MISSING METHODS ==========

    /**
     * Show login form (redirect to Laravel auth)
     */
    public function loginForm()
    {
        return redirect()->route('login');
    }

    /**
     * Show register form (redirect to Laravel auth)
     */
    public function registerForm()
    {
        return redirect()->route('register');
    }

    /**
     * Handle login (redirect to Laravel auth)
     */
    public function login(Request $request)
    {
        return redirect()->route('login');
    }

    /**
     * Handle registration (redirect to Laravel auth)
     */
    public function register(Request $request)
    {
        return redirect()->route('register');
    }

    /**
     * Handle logout
     */
    public function logout()
    {
        auth()->logout();
        return redirect()->route('home');
    }
}