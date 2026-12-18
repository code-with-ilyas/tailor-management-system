<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\Checkout\Session;
use Stripe\PaymentIntent;

class StripePaymentController extends Controller
{
    /**
     * Create Stripe Checkout Session
     */
    public function checkout($orderId)
    {
        $order = Order::with(['items', 'customer'])->findOrFail($orderId);

        $secret = config('services.stripe.secret') ?: env('STRIPE_SECRET');
        if (empty($secret) || str_contains($secret, 'your_') || str_ends_with($secret, '_key')) {
            return redirect()->route('ecommerce.order-success', $order->id)
                ->with('success', "Order {$order->order_number} placed! Note: Online card payment (Stripe API key) is not configured yet, so please pay on delivery or at the shop.");
        }

        try {
            Stripe::setApiKey($secret);
            $currency = strtolower(\App\Services\BranchContext::active()?->currency ?? 'pkr');

            $lineItems = [];
            foreach ($order->items as $item) {
                $lineItems[] = [
                    'price_data' => [
                        'currency' => $currency,
                        'product_data' => [
                            'name' => $item->design_name,
                        ],
                        'unit_amount' => (int) round($item->unit_price * 100),
                    ],
                    'quantity' => $item->quantity,
                ];
            }

            $checkoutSession = Session::create([
                'payment_method_types' => ['card'],
                'line_items' => $lineItems,
                'mode' => 'payment',
                'success_url' => route('stripe.success', $orderId),
                'cancel_url' => route('stripe.cancel', $orderId),
                'metadata' => [
                    'order_id' => $orderId,
                    'order_number' => $order->order_number,
                ],
                'customer_email' => $order->customer?->email,
            ]);

            return redirect($checkoutSession->url);
        } catch (\Throwable $e) {
            return redirect()->route('ecommerce.order-success', $order->id)
                ->with('error', 'Online card payment could not be initiated (' . $e->getMessage() . '). Your order ' . $order->order_number . ' is saved — you can pay at the shop or on delivery.');
        }
    }
    
    /**
     * Payment Success
     */
    public function success($orderId)
    {
        $order = Order::findOrFail($orderId);
        
        // Update order payment status
        $order->update([
            'paid_amount' => $order->total_amount,
            'remaining_amount' => 0,
            'payment_method' => 'online',
        ]);
        
        // Create payment record
        Payment::create([
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'amount' => $order->total_amount,
            'payment_date' => now(),
            'payment_method' => 'online',
            'transaction_id' => 'STRIPE_' . time(),
            'notes' => 'Paid via Stripe',
            'created_by' => null,
        ]);
        
        return redirect()->route('ecommerce.order-success', $order)
            ->with('success', 'Payment successful! Your order has been confirmed.');
    }
    
    /**
     * Payment Cancel
     */
    public function cancel($orderId)
    {
        $order = Order::findOrFail($orderId);
        
        return redirect()->route('ecommerce.checkout')
            ->with('error', 'Payment cancelled. Please try again.');
    }
    
    /**
     * Webhook handler for Stripe events
     */
    public function webhook(Request $request)
    {
        $payload = $request->getContent();
        $sig_header = $request->header('Stripe-Signature');
        $endpoint_secret = env('STRIPE_WEBHOOK_SECRET');
        
        try {
            $event = \Stripe\Webhook::constructEvent($payload, $sig_header, $endpoint_secret);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Webhook error'], 400);
        }
        
        switch ($event->type) {
            case 'checkout.session.completed':
                $session = $event->data->object;
                $orderId = $session->metadata->order_id;
                $order = Order::find($orderId);
                
                if ($order) {
                    $order->update([
                        'paid_amount' => $order->total_amount,
                        'remaining_amount' => 0,
                        'status' => 'confirmed',
                    ]);
                    
                    Payment::create([
                        'order_id' => $order->id,
                        'customer_id' => $order->customer_id,
                        'amount' => $order->total_amount,
                        'payment_date' => now(),
                        'payment_method' => 'online',
                        'transaction_id' => $session->payment_intent,
                        'notes' => 'Paid via Stripe',
                    ]);
                }
                break;
        }
        
        return response()->json(['status' => 'success']);
    }
}