<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Order;
use App\Models\Customer;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with(['order', 'customer', 'creator']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('transaction_id', 'like', "%{$search}%")
                  ->orWhere('payment_method', 'like', "%{$search}%")
                  ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhere('whatsapp_number', 'like', "%{$search}%"))
                  ->orWhereHas('order', fn ($oq) => $oq->where('order_number', 'like', "%{$search}%"));
                if (is_numeric(str_replace(',', '', $search))) {
                    $q->orWhere('amount', str_replace(',', '', $search));
                }
            });
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        $summaryQuery = clone $query;
        $summary = [
            'count' => (clone $summaryQuery)->count(),
            'total' => (clone $summaryQuery)->sum('amount'),
            'this_month' => (clone $summaryQuery)->whereBetween('payment_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('amount'),
        ];
        $summary['average'] = $summary['count'] > 0 ? $summary['total'] / $summary['count'] : 0;

        $payments = $query->latest('payment_date')->paginate(15)->withQueryString();

        if ($request->ajax() || $request->boolean('ajax')) {
            return view('payments._results', compact('payments', 'summary'));
        }

        return view('payments.index', compact('payments', 'summary'));
    }

    public function create(Request $request)
    {
        $order_id = $request->order_id;
        $order = null;
        $remainingAmount = 0;

        if ($order_id) {
            $order = Order::with('customer')->find($order_id);
            if ($order) {
                $remainingAmount = $order->remaining_amount;
            }
        }

        // Open orders for the dropdown, plus the requested order even
        // when fully paid (advance payments stay possible). Cancelled
        // orders never accept payments, so they are excluded.
        $orders = Order::with('customer')
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->where(function ($q) use ($order) {
                $q->where('remaining_amount', '>', 0);
                if ($order) {
                    $q->orWhere('id', $order->id);
                }
            })
            ->latest()
            ->get();
        $customers = Customer::all();

        return view('payments.create', compact('orders', 'customers', 'order', 'remainingAmount'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|integer',
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'payment_method' => 'required|in:cash,card,online,bank',
            'transaction_id' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        // Scoped lookup: a foreign tenant's order is simply not found.
        $order = Order::findOrFail($validated['order_id']);

        if ($order->status === Order::STATUS_CANCELLED) {
            throw ValidationException::withMessages(['order_id' => 'Payments cannot be recorded against a cancelled order.']);
        }

        // Overpayment is allowed and held as advance credit; remaining floors at 0.
        if (!\App\Support\FormToken::consume($request, 'payment-create')) {
            return back()->withInput()->with('error', 'This payment form was already submitted. Please check the payments list before recording another payment.');
        }

        $payment = DB::transaction(function () use ($validated, $order) {
            $payment = Payment::create([
                'tenant_id' => $order->tenant_id,
                'branch_id' => $order->branch_id,
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'amount' => Money::fromPaisa(Money::toPaisa($validated['amount'])),
                'payment_date' => $validated['payment_date'],
                'payment_method' => $validated['payment_method'],
                'payment_type' => Money::toPaisa($validated['amount']) >= Money::toPaisa($order->remaining_amount) ? 'full' : 'partial',
                'transaction_id' => $validated['transaction_id'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $order->syncPaymentTotals();

            return $payment;
        });

        $advanceNote = Money::toPaisa($order->advance_amount) > 0
            ? ' Advance credit held: ' . Money::format($order->advance_amount) . '.'
            : '';

        \App\Services\NotificationService::paymentReceived($payment->fresh());
        \App\Models\ActivityLog::record('payment', 'payments', "Payment " . Money::format($payment->amount) . " recorded for order {$order->order_number}.");

        return redirect()->route('orders.show', $order)
            ->with('success', 'Payment of ' . Money::format($payment->amount) . ' recorded successfully!' . $advanceNote);
    }

    public function show(Payment $payment)
    {
        $payment->load(['order', 'customer', 'creator']);
        return view('payments.show', compact('payment'));
    }

    /** Standalone thermal receipt (auto-prints with ?print=1, returns after print). */
    public function receipt(Payment $payment)
    {
        $payment->load(['order', 'customer', 'creator', 'branch']);
        $branch = $payment->branch ?: $payment->order?->branch;

        return view('payments.receipt', compact('payment', 'branch'));
    }

    public function edit(Payment $payment)
    {
        return view('payments.edit', compact('payment'));
    }

    public function update(Request $request, Payment $payment)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'payment_method' => 'required|in:cash,card,online,bank',
            'transaction_id' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($validated, $payment) {
            $payment->update([
                'amount' => Money::fromPaisa(Money::toPaisa($validated['amount'])),
                'payment_date' => $validated['payment_date'],
                'payment_method' => $validated['payment_method'],
                'transaction_id' => $validated['transaction_id'] ?? $payment->transaction_id,
                'notes' => $validated['notes'] ?? null,
            ]);

            $payment->order->syncPaymentTotals();
        });

        \App\Models\ActivityLog::record('update', 'payments', "Payment #{$payment->id} updated to " . Money::format($payment->amount) . ".");

        return redirect()->route('payments.show', $payment)
            ->with('success', 'Payment updated successfully!');
    }

    public function destroy(Payment $payment)
    {
        $order = $payment->order;

        DB::transaction(function () use ($payment, $order) {
            $payment->delete();
            $order->syncPaymentTotals();
        });

        \App\Models\ActivityLog::record('delete', 'payments', "Payment " . Money::format($payment->amount) . " deleted from order {$order->order_number}.");

        return redirect()->route('orders.show', $order)
            ->with('success', 'Payment deleted successfully!');
    }
}
