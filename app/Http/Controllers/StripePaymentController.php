<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\StorefrontContext;
use App\Services\StripeGateway;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Stripe payments are accepted ONLY after server-side verification:
 * the success URL retrieves the Checkout Session from Stripe and checks
 * payment_status, order metadata and amount; the webhook verifies the
 * Stripe signature. Both paths funnel into one idempotent applier, so
 * duplicate callbacks never create duplicate payments. Visiting the
 * success URL by itself pays nothing.
 */
class StripePaymentController extends Controller
{
    public function __construct(private StripeGateway $stripe)
    {
    }

    public function checkout($orderId)
    {
        $order = Order::with(['items', 'customer'])->findOrFail($orderId);
        $this->authorizeOrderAccess($order);

        if (Money::toPaisa($order->remaining_amount) <= 0) {
            return redirect()->to(StorefrontContext::orderSuccessUrl($order))
                ->with('success', "Order {$order->order_number} is already fully paid.");
        }

        if (!$this->stripe->isConfigured()) {
            return redirect()->to(StorefrontContext::orderSuccessUrl($order))
                ->with('success', "Order {$order->order_number} placed! Online card payment is not configured yet, so please pay on delivery or at the shop.");
        }

        try {
            $currency = strtolower($order->branch?->currency ?? \App\Services\BranchContext::active()?->currency ?? 'pkr');
            $amountPaisa = Money::toPaisa($order->remaining_amount);

            $session = $this->stripe->createCheckoutSession([
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => $currency,
                        'product_data' => ['name' => 'Order ' . $order->order_number . ' — balance payment'],
                        'unit_amount' => $amountPaisa,
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'success_url' => route('stripe.success', $order->id) . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('stripe.cancel', $order->id),
                'metadata' => [
                    'order_id' => (string) $order->id,
                    'order_number' => $order->order_number,
                    'amount_paisa' => (string) $amountPaisa,
                ],
                'customer_email' => $order->customer?->email,
            ]);

            $order->update(['stripe_session_id' => $session->id]);

            return redirect($session->url);
        } catch (\Throwable $e) {
            return redirect()->to(StorefrontContext::orderSuccessUrl($order))
                ->with('error', 'Online card payment could not be initiated. Your order ' . $order->order_number . ' is saved — you can pay at the shop or on delivery.');
        }
    }

    public function success(Request $request, $orderId)
    {
        $order = Order::findOrFail($orderId);
        $sessionId = $request->query('session_id');

        if (!$this->stripe->isConfigured() || !$sessionId) {
            return redirect()->to(StorefrontContext::orderSuccessUrl($order))
                ->with('error', 'We could not verify this payment. If you paid by card, it will be confirmed automatically once Stripe notifies us.');
        }

        try {
            $session = $this->stripe->retrieveSession($sessionId);
        } catch (\Throwable $e) {
            return redirect()->to(StorefrontContext::orderSuccessUrl($order))
                ->with('error', 'We could not verify this payment with Stripe. Please contact the shop if you were charged.');
        }

        if (!$this->sessionPaysOrder($session, $order)) {
            return redirect()->to(StorefrontContext::orderSuccessUrl($order))
                ->with('error', 'This payment could not be verified for your order.');
        }

        $this->applyVerifiedPayment($order, (int) $session->amount_total, $session->payment_intent ?: $session->id);

        return redirect()->to(StorefrontContext::orderSuccessUrl($order))
            ->with('success', 'Payment successful! Your order has been confirmed.');
    }

    public function cancel($orderId)
    {
        $order = Order::findOrFail($orderId);

        return redirect()->to(StorefrontContext::orderSuccessUrl($order))
            ->with('error', 'Card payment was cancelled. Your order is saved — you can pay at the shop or on delivery.');
    }

    public function webhook(Request $request)
    {
        if (!$this->stripe->webhookSecret()) {
            return response()->json(['error' => 'Webhook not configured'], 400);
        }

        try {
            $event = $this->stripe->constructWebhookEvent(
                $request->getContent(),
                $request->header('Stripe-Signature')
            );
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        if ($event->type === 'checkout.session.completed') {
            $session = $event->data->object;
            $order = Order::withoutGlobalScopes()->find($session->metadata->order_id ?? null);

            if ($order && $this->sessionPaysOrder($session, $order)) {
                $this->applyVerifiedPayment($order, (int) $session->amount_total, $session->payment_intent ?: $session->id);
            }
        }

        return response()->json(['status' => 'success']);
    }

    /** A session pays an order only if Stripe says paid, metadata matches, and the amount covers the expected balance. */
    private function sessionPaysOrder($session, Order $order): bool
    {
        if (($session->payment_status ?? null) !== 'paid') {
            return false;
        }
        if ((string) ($session->metadata->order_id ?? '') !== (string) $order->id) {
            return false;
        }
        $expected = isset($session->metadata->amount_paisa)
            ? (int) $session->metadata->amount_paisa
            : Money::toPaisa($order->remaining_amount);

        return (int) $session->amount_total >= $expected && $expected > 0;
    }

    /** Idempotent: the same Stripe transaction can only ever create one Payment. */
    private function applyVerifiedPayment(Order $order, int $amountPaisa, string $transactionId): Payment
    {
        return DB::transaction(function () use ($order, $amountPaisa, $transactionId) {
            $existing = Payment::withoutGlobalScopes()->where('transaction_id', $transactionId)->first();
            if ($existing) {
                return $existing;
            }

            $locked = Order::withoutGlobalScopes()->lockForUpdate()->find($order->id);

            $payment = Payment::create([
                'tenant_id' => $locked->tenant_id,
                'branch_id' => $locked->branch_id,
                'order_id' => $locked->id,
                'customer_id' => $locked->customer_id,
                'amount' => Money::fromPaisa($amountPaisa),
                'payment_date' => now()->toDateString(),
                'payment_method' => 'online',
                'payment_type' => 'full',
                'transaction_id' => $transactionId,
                'notes' => 'Paid via Stripe (verified)',
                'created_by' => null,
            ]);

            $locked->syncPaymentTotals();

            if ($locked->status === Order::STATUS_PENDING) {
                $locked->transitionTo(Order::STATUS_CONFIRMED, 'Confirmed after verified Stripe payment');
            }

            return $payment;
        });
    }

    /** Checkout may only be started by the owning customer, the just-placed guest order, or staff. */
    private function authorizeOrderAccess(Order $order): void
    {
        $customer = auth()->guard('customer')->user();
        if ($customer && $customer->id === $order->customer_id) {
            return;
        }
        if (auth()->check()) {
            return; // staff (tenant scope already applied to the lookup)
        }
        if ((int) session('last_order_id') === $order->id && (int) session('last_order_tenant_id') === (int) $order->tenant_id) {
            return;
        }
        abort(403, 'This order does not belong to your session.');
    }
}
