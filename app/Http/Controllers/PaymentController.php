<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Order;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    /**
     * Display a listing of payments.
     */
    public function index()
    {
        $payments = Payment::with(['order', 'customer', 'creator'])->latest()->paginate(10);
        return view('payments.index', compact('payments'));
    }

    /**
     * Show the form for creating a new payment.
     */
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

        $orders = Order::where('remaining_amount', '>', 0)->get();
        $customers = Customer::all();

        return view('payments.create', compact('orders', 'customers', 'order', 'remainingAmount'));
    }

    /**
     * Store a newly created payment in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'payment_method' => 'required|string',
        ]);

        $order = Order::find($request->order_id);

        if ($request->amount > $order->remaining_amount) {
            return back()->with('error', 'Payment amount cannot exceed remaining balance of AED ' . number_format($order->remaining_amount, 2));
        }

        DB::beginTransaction();

        try {
            // Create payment
            $payment = Payment::create([
                'order_id' => $request->order_id,
                'customer_id' => $order->customer_id,
                'amount' => $request->amount,
                'payment_date' => $request->payment_date,
                'payment_method' => $request->payment_method,
                'transaction_id' => $request->transaction_id,
                'notes' => $request->notes,
                'created_by' => auth()->id(),
            ]);

            // Update order paid amount
            $newPaidAmount = $order->paid_amount + $request->amount;
            $newRemainingAmount = $order->total_amount - $newPaidAmount;

            $order->update([
                'paid_amount' => $newPaidAmount,
                'remaining_amount' => $newRemainingAmount,
            ]);

            DB::commit();

            return redirect()->route('orders.show', $order)
                ->with('success', 'Payment of AED ' . number_format($request->amount, 2) . ' recorded successfully!');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Error recording payment: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified payment.
     */
    public function show(Payment $payment)
    {
        $payment->load(['order', 'customer', 'creator']);
        return view('payments.show', compact('payment'));
    }

    /**
     * Show the form for editing the specified payment.
     */
    public function edit(Payment $payment)
    {
        return view('payments.edit', compact('payment'));
    }

    /**
     * Update the specified payment in storage.
     */
    public function update(Request $request, Payment $payment)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'payment_method' => 'required|string',
        ]);

        $order = $payment->order;
        $otherPaymentsTotal = $order->payments()->where('id', '!=', $payment->id)->sum('amount');

        if ($request->amount + $otherPaymentsTotal > $order->total_amount) {
            return back()->with('error', 'Total payments cannot exceed order amount!');
        }

        DB::beginTransaction();

        try {
            $oldAmount = $payment->amount;
            
            $payment->update([
                'amount' => $request->amount,
                'payment_date' => $request->payment_date,
                'payment_method' => $request->payment_method,
                'transaction_id' => $request->transaction_id,
                'notes' => $request->notes,
            ]);

            // Update order paid amount
            $newPaidAmount = $order->paid_amount - $oldAmount + $request->amount;
            $newRemainingAmount = $order->total_amount - $newPaidAmount;

            $order->update([
                'paid_amount' => $newPaidAmount,
                'remaining_amount' => $newRemainingAmount,
            ]);

            DB::commit();

            return redirect()->route('payments.show', $payment)
                ->with('success', 'Payment updated successfully!');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Error updating payment: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified payment from storage.
     */
    public function destroy(Payment $payment)
    {
        $order = $payment->order;

        DB::beginTransaction();

        try {
            // Update order paid amount
            $newPaidAmount = $order->paid_amount - $payment->amount;
            $newRemainingAmount = $order->total_amount - $newPaidAmount;

            $order->update([
                'paid_amount' => $newPaidAmount,
                'remaining_amount' => $newRemainingAmount,
            ]);

            $payment->delete();

            DB::commit();

            return redirect()->route('orders.show', $order)
                ->with('success', 'Payment deleted successfully!');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Error deleting payment: ' . $e->getMessage());
        }
    }
}