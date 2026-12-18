<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Measurement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    /**
     * Checkout page
     */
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

        return view('ecommerce.checkout', compact('cart', 'total', 'customer', 'measurements'));
    }

    public function process(Request $request)
    {
        $cart = session()->get('cart', []);

        if (empty($cart)) {
            return redirect()->route('ecommerce.cart')
                ->with('error', 'Your cart is empty!');
        }

        // If not logged in, validate customer info
        if (!auth()->guard('customer')->check()) {
            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email',
                'phone' => 'required|string|max:20',
            ]);

            $customer = \App\Models\Customer::updateOrCreate(
                ['email' => $request->email],
                [
                    'name' => $request->name,
                    'phone' => $request->phone,
                    'address' => $request->address,
                    'city' => $request->city,
                ]
            );
        } else {
            $customer = auth()->guard('customer')->user();
        }

        DB::beginTransaction();

        try {
            // Calculate totals
            $subtotal = 0;
            foreach ($cart as $item) {
                $subtotal += $item['price'] * $item['quantity'];
            }

            $discount = 0;
            $tax = $subtotal * 0.05; // 5% VAT
            $totalAmount = $subtotal + $tax - $discount;

            // Generate guaranteed unique order number
            $orderNumber = Order::generateUniqueOrderNumber();

            // Create order
            $order = Order::create([
                'branch_id' => \App\Services\BranchContext::active()?->id,
                'order_number' => $orderNumber,
                'customer_id' => $customer->id,
                'measurement_id' => $request->measurement_id,
                'order_date' => now(),
                'delivery_date' => $request->delivery_date,
                'status' => 'pending',
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'total_amount' => $totalAmount,
                'paid_amount' => 0,
                'remaining_amount' => $totalAmount,
                'notes' => $request->notes,
                'delivery_address' => $request->delivery_address ?? $customer->address,
                'payment_method' => $request->payment_method ?? 'cash',
            ]);

            // Create order items
            foreach ($cart as $item) {
                $design = \App\Models\Design::find($item['id']);

                OrderItem::create([
                    'order_id' => $order->id,
                    'design_id' => $item['id'],
                    'design_name' => $item['name'],
                    'category' => $design->category,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['price'],
                    'total' => $item['price'] * $item['quantity'],
                    'customization_notes' => $request->customization_notes,
                ]);
            }

            DB::commit();

            // Clear cart
            session()->forget('cart');

            // Check if payment method is card (Stripe)
            if ($request->payment_method == 'card') {
                return redirect()->route('stripe.checkout', $order->id);
            }

            return redirect()->route('ecommerce.order-success', $order)
                ->with('success', 'Order placed successfully! Your order number is ' . $orderNumber);
        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Error processing order: ' . $e->getMessage());
        }
    }

    /**
     * Order success page
     */
    public function success(Order $order)
    {
        return view('ecommerce.order-success', compact('order'));
    }

    
}
