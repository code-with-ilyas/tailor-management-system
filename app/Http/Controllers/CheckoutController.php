<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\StorefrontContext;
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
        $cart = StorefrontContext::validatedCart();

        if (empty($cart)) {
            return redirect()->to(storefront_route('cart'))
                ->with('error', 'Your cart is empty!');
        }

        $totals = StorefrontContext::cartTotals($cart);
        $customer = StorefrontContext::customer();
        $measurements = $customer
            ? $customer->measurements()->withoutGlobalScopes()
                ->where('tenant_id', $customer->tenant_id)
                ->latest()
                ->get()
            : collect();
        $stripeEnabled = $this->stripe->isConfigured();

        return view('ecommerce.checkout', [
            'cart' => $cart,
            'totals' => $totals,
            'subtotal' => $totals['subtotal'],
            'tax' => $totals['tax'],
            'deliveryFee' => $totals['delivery_fee'],
            'total' => $totals['total'],
            'customer' => $customer,
            'measurements' => $measurements,
            'stripeEnabled' => $stripeEnabled,
        ]);
    }

    public function process(Request $request)
    {
        $tenant = StorefrontContext::tenant();
        $branch = StorefrontContext::branch();

        if (!$tenant || !$branch) {
            return redirect()->to(storefront_route('shop'))
                ->with('error', 'This shop is not available for ordering right now.');
        }

        $cart = StorefrontContext::validatedCart();
        if (empty($cart)) {
            return redirect()->to(storefront_route('cart'))
                ->with('error', 'Your cart is empty or its designs are no longer available in this shop.');
        }

        if (!$tenant->canCreateOrder()) {
            return redirect()->to(storefront_route('cart'))
                ->with('error', 'This shop has reached its monthly order limit. Please contact the shop directly.');
        }

        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'delivery_address' => 'nullable|string|max:500',
            'delivery_date' => 'nullable|date',
            'measurement_id' => 'nullable|integer',
            'customization_notes' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:1000',
            'payment_method' => 'nullable|in:cash,card,bank',
        ]);

        $customer = StorefrontContext::customer();

        if (!$customer) {
            $guest = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255',
                'phone' => 'required|string|max:50',
            ]);
            $validated = array_merge($validated, $guest);
            $customer = $this->resolveGuestCustomer($request, $branch);
        }

        $measurementId = $validated['measurement_id'] ?? null;
        if ($measurementId) {
            $owns = $customer->measurements()->withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('id', $measurementId)
                ->exists();

            if (!$owns) {
                throw ValidationException::withMessages([
                    'measurement_id' => 'The selected measurement does not belong to your account in this shop.',
                ]);
            }
        }

        if (!\App\Support\FormToken::consume($request, 'checkout')) {
            return redirect()->to(storefront_route('cart'))
                ->with('error', 'This checkout was already submitted. Please check your orders before placing another one.');
        }

        $order = DB::transaction(function () use ($request, $validated, $cart, $customer, $tenant, $branch, $measurementId) {
            $designIds = collect($cart)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $designs = StorefrontContext::designsQuery()
                ->whereIn('id', $designIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($designs->count() !== count($designIds)) {
                throw ValidationException::withMessages([
                    'cart' => 'One or more designs in your cart are no longer available in this shop. Please review your cart.',
                ]);
            }

            $lines = [];
            $subtotalPaisa = 0;
            foreach ($cart as $item) {
                $design = $designs->get((int) $item['id']);
                $quantity = max(1, min(50, (int) $item['quantity']));
                $unitPaisa = Money::toPaisa($design->price);
                $linePaisa = $unitPaisa * $quantity;
                $subtotalPaisa += $linePaisa;
                $lines[] = [
                    'design' => $design,
                    'quantity' => $quantity,
                    'unit_paisa' => $unitPaisa,
                    'line_paisa' => $linePaisa,
                ];
            }

            $taxPaisa = (int) round($subtotalPaisa * 0.05);
            $deliveryFeePaisa = StorefrontContext::deliveryFeePaisa();
            $totalPaisa = $subtotalPaisa + $taxPaisa + $deliveryFeePaisa;

            $order = Order::create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'order_number' => Order::generateUniqueOrderNumber(),
                'customer_id' => $customer->id,
                'measurement_id' => $measurementId,
                'order_date' => now()->toDateString(),
                'delivery_date' => $validated['delivery_date'] ?? null,
                'status' => Order::STATUS_PENDING,
                'subtotal' => Money::fromPaisa($subtotalPaisa),
                'discount' => '0.00',
                'tax' => Money::fromPaisa($taxPaisa),
                'delivery_fee' => Money::fromPaisa($deliveryFeePaisa),
                'total_amount' => Money::fromPaisa($totalPaisa),
                'paid_amount' => '0.00',
                'remaining_amount' => Money::fromPaisa($totalPaisa),
                'notes' => $validated['notes'] ?? null,
                'delivery_address' => $validated['delivery_address'] ?? $validated['address'] ?? $customer->address,
                'payment_method' => $validated['payment_method'] ?? 'cash',
                'guest_name' => $validated['name'] ?? $customer->name,
                'guest_email' => $validated['email'] ?? $customer->email,
                'guest_phone' => $validated['phone'] ?? $customer->phone,
            ]);

            foreach ($lines as $line) {
                $design = $line['design'];
                OrderItem::create([
                    'tenant_id' => $tenant->id,
                    'order_id' => $order->id,
                    'design_id' => $design->id,
                    'design_name' => $design->name,
                    'category' => $design->category,
                    'quantity' => $line['quantity'],
                    'unit_price' => Money::fromPaisa($line['unit_paisa']),
                    'total' => Money::fromPaisa($line['line_paisa']),
                    'customization_notes' => $validated['customization_notes'] ?? null,
                ]);
            }

            $order->statusLogs()->create([
                'tenant_id' => $tenant->id,
                'status' => Order::STATUS_PENDING,
                'notes' => 'Order placed online',
                'changed_by' => null,
            ]);

            return $order;
        });

        StorefrontContext::forgetCart();
        session([
            'last_order_id' => $order->id,
            'last_order_tenant_id' => $tenant->id,
        ]);

        if (($validated['payment_method'] ?? 'cash') === 'card' && $this->stripe->isConfigured()) {
            return redirect()->route('stripe.checkout', $order->id);
        }

        return redirect()->to(StorefrontContext::orderSuccessUrl($order))
            ->with('success', 'Order placed successfully! Your order number is ' . $order->order_number);
    }

    /**
     * Guest checkout identity rules, always inside the resolved shop:
     * registered emails must log in; guest records are reused without
     * being overwritten; new guests belong to this tenant and branch only.
     */
    private function resolveGuestCustomer(Request $request, $branch): Customer
    {
        $existing = Customer::withoutGlobalScopes()
            ->where('tenant_id', $branch->tenant_id)
            ->where('email', strtolower(trim((string) $request->email)))
            ->first();

        if ($existing && $existing->password) {
            throw ValidationException::withMessages([
                'email' => 'An account with this email already exists in this shop. Please log in to place your order.',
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
            'tenant_id' => $branch->tenant_id,
            'branch_id' => $branch->id,
            'name' => $request->name,
            'email' => strtolower(trim((string) $request->email)),
            'phone' => $request->phone,
            'address' => $request->address,
            'city' => $request->city,
            'is_active' => true,
        ]);
    }

    public function success(Request $request)
    {
        // Resolve by route-parameter name: on /shop/{tenantSlug}/... routes
        // implicit binding does not reach this argument (the tenant slug
        // string is passed positionally), which 500s the confirmation page.
        $order = Order::withoutGlobalScopes()->findOrFail($request->route('order'));

        $tenant = StorefrontContext::tenant();
        if ($tenant && (int) $order->tenant_id !== (int) $tenant->id) {
            abort(404);
        }

        $customer = StorefrontContext::customer();
        $staff = auth()->user();
        $staffOwns = $staff && ($staff->isMasterAdmin() || (int) $staff->tenant_id === (int) $order->tenant_id);
        $guestOwns = (int) session('last_order_id') === $order->id
            && (int) session('last_order_tenant_id') === (int) $order->tenant_id;

        if (!(($customer && $customer->id === $order->customer_id) || $guestOwns || $staffOwns)) {
            abort(403, 'This order confirmation is not available for your session.');
        }

        $order->load(['customer', 'items', 'branch', 'tenant']);

        return view('ecommerce.order-success', compact('order'));
    }
}
