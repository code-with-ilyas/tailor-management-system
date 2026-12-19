<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Design;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\BranchContext;
use App\Services\StripeGateway;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(private StripeGateway $stripe)
    {
    }

    public function index()
    {
        $cart = session()->get('cart', []);

        if (empty($cart)) {
            return redirect()->route('ecommerce.cart')
                ->with('error', 'Your cart is empty!');
        }

        $total = 0;
        foreach ($cart as $item) {
            $total += $item['price'] * $item['quantity'];
        }

        $customer = auth()->guard('customer')->user();
        $measurements = $customer ? $customer->measurements : collect();
        $stripeEnabled = $this->stripe->isConfigured();

        return view('ecommerce.checkout', compact('cart', 'total', 'customer', 'measurements', 'stripeEnabled'));
    }

    public function process(Request $request)
    {
        $cart = session()->get('cart', []);

        if (empty($cart)) {
            return redirect()->route('ecommerce.cart')
                ->with('error', 'Your cart is empty!');
        }

        $branch = BranchContext::active();
        $customer = auth()->guard('customer')->user();

        // Plan monthly order limit
        $tenant = $branch?->tenant;
        if ($tenant && !$tenant->canCreateOrder()) {
            return redirect()->route('ecommerce.cart')
                ->with('error', 'This shop has reached its monthly order limit. Please contact the shop directly.');
        }

        if (!$customer) {
            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email',
                'phone' => 'required|string|max:20',
            ]);

            $customer = $this->resolveGuestCustomer($request, $branch);
        }

        // A measurement may only be attached by its owner.
        $measurementId = $request->measurement_id ?: null;
        if ($measurementId) {
            $owns = $customer->measurements()->where('id', $measurementId)->exists();
            if (!$owns) {
                throw ValidationException::withMessages([
                    'measurement_id' => 'The selected measurement does not belong to your account.',
                ]);
            }
        }

        $order = DB::transaction(function () use ($request, $cart, $customer, $branch, $measurementId) {
            $subtotalPaisa = 0;
            foreach ($cart as $item) {
                $subtotalPaisa += Money::toPaisa(Money::lineTotal((int) $item['quantity'], $item['price']));
            }
            $taxPaisa = (int) round($subtotalPaisa * 0.05);
            $totalPaisa = $subtotalPaisa + $taxPaisa;

            $order = Order::create([
                'tenant_id' => $branch?->tenant_id,
                'branch_id' => $branch?->id,
                'order_number' => Order::generateUniqueOrderNumber(),
                'customer_id' => $customer->id,
                'measurement_id' => $measurementId,
                'order_date' => now(),
                'delivery_date' => $request->delivery_date,
                'status' => Order::STATUS_PENDING,
                'subtotal' => Money::fromPaisa($subtotalPaisa),
                'discount' => '0.00',
                'tax' => Money::fromPaisa($taxPaisa),
                'total_amount' => Money::fromPaisa($totalPaisa),
                'paid_amount' => '0.00',
                'remaining_amount' => Money::fromPaisa($totalPaisa),
                'notes' => $request->notes,
                'delivery_address' => $request->delivery_address ?? $customer->address,
                'payment_method' => $request->payment_method ?? 'cash',
                // Snapshot of who placed the order; the customer record itself
                // is never rewritten by a guest checkout.
                'guest_name' => $request->name ?? $customer->name,
                'guest_email' => $request->email ?? $customer->email,
                'guest_phone' => $request->phone ?? $customer->phone,
            ]);

            foreach ($cart as $item) {
                $design = Design::find($item['id']);
                if (!$design) {
                    continue;
                }
                OrderItem::create([
                    'tenant_id' => $order->tenant_id,
                    'order_id' => $order->id,
                    'design_id' => $design->id,
                    'design_name' => $design->name,
                    'category' => $design->category,
                    'quantity' => (int) $item['quantity'],
                    'unit_price' => Money::fromPaisa(Money::toPaisa($design->price)),
                    'total' => Money::lineTotal((int) $item['quantity'], $design->price),
                    'customization_notes' => $request->customization_notes,
                ]);
            }

            $order->statusLogs()->create([
                'tenant_id' => $order->tenant_id,
                'status' => Order::STATUS_PENDING,
                'notes' => 'Order placed online',
                'changed_by' => null,
            ]);

            return $order;
        });

        session()->forget('cart');
        session(['last_order_id' => $order->id]);

        if ($request->payment_method == 'card' && $this->stripe->isConfigured()) {
            return redirect()->route('stripe.checkout', $order->id);
        }

        return redirect()->route('ecommerce.order-success', $order)
            ->with('success', 'Order placed successfully! Your order number is ' . $order->order_number);
    }

    /**
     * Guest checkout identity rules:
     * - An email belonging to a registered (password) account requires login.
     * - An existing guest record is reused but NEVER overwritten; only blank
     *   fields are filled.
     * - Otherwise a fresh guest customer is created for this shop.
     */
    private function resolveGuestCustomer(Request $request, $branch): Customer
    {
        $existing = Customer::withoutGlobalScopes()
            ->where('email', $request->email)
            ->when($branch?->tenant_id, fn ($q) => $q->where('tenant_id', $branch->tenant_id))
            ->first();

        if ($existing && $existing->password) {
            throw ValidationException::withMessages([
                'email' => 'An account with this email already exists. Please log in to place your order.',
            ]);
        }

        if ($existing) {
            $existing->fill(array_filter([
                'phone' => $existing->phone ?: $request->phone,
                'address' => $existing->address ?: $request->address,
                'city' => $existing->city ?: $request->city,
            ]))->save();

            return $existing;
        }

        return Customer::create([
            'tenant_id' => $branch?->tenant_id,
            'branch_id' => $branch?->id,
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'city' => $request->city,
            'is_active' => true,
        ]);
    }

    public function success(Order $order)
    {
        $customer = auth()->guard('customer')->user();
        $owns = ($customer && $customer->id === $order->customer_id)
            || (int) session('last_order_id') === $order->id
            || auth()->check();

        if (!$owns) {
            abort(403, 'This order confirmation is not available for your session.');
        }

        return view('ecommerce.order-success', compact('order'));
    }
}
