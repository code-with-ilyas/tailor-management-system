<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Customer;
use App\Models\Design;
use App\Models\Measurement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * Display a listing of orders.
     */
    public function index(Request $request)
    {
        $query = Order::with(['customer', 'items', 'tailor', 'cuttingMaster']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%")
                         ->orWhere('whatsapp_number', 'like', "%{$search}%");
                  })
                  ->orWhereHas('tailor', fn ($tq) => $tq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_status')) {
            if ($request->payment_status === 'paid') {
                $query->where('remaining_amount', '<=', 0);
            } elseif ($request->payment_status === 'partial') {
                $query->where('paid_amount', '>', 0)->where('remaining_amount', '>', 0);
            } elseif ($request->payment_status === 'unpaid') {
                $query->where('remaining_amount', '>', 0);
            }
        }

        if ($request->boolean('late')) {
            $query->whereNotIn('status', [Order::STATUS_READY, Order::STATUS_DELIVERED, Order::STATUS_CANCELLED])
                  ->whereDate('delivery_date', '<', now()->toDateString());
        }

        if ($request->filled('from_date')) {
            $query->whereDate('order_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('order_date', '<=', $request->to_date);
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        return view('orders.index', compact('orders'));
    }

    /**
     * Show the form for creating a new order.
     */
    public function create()
    {
        $customers = Customer::where('is_active', true)->get();
        $designs = Design::where('is_active', true)->get();
        return view('orders.create', compact('customers', 'designs'));
    }

    /**
     * Store a newly created order in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'order_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.design_id' => 'required|exists:designs,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();

        try {
            // Generate guaranteed unique order number
            $orderNumber = Order::generateUniqueOrderNumber();

            // Calculate totals
            $subtotal = 0;
            foreach ($request->items as $item) {
                $subtotal += $item['quantity'] * $item['unit_price'];
            }

            $discount = $request->discount ?? 0;
            $tax = $request->tax ?? 0;
            $urgentCharges = $request->boolean('is_urgent') ? ($request->urgent_charges ?? 0) : 0;
            $extraCharges = $request->extra_charges ?? 0;
            $totalAmount = $subtotal - $discount + $tax + $urgentCharges + $extraCharges;

            // Create order
            $order = Order::create([
                'branch_id' => \App\Services\BranchContext::active()?->id,
                'order_number' => $orderNumber,
                'customer_id' => $request->customer_id,
                'measurement_id' => $request->measurement_id,
                'cutting_master_id' => $request->cutting_master_id ?: null,
                'tailor_id' => $request->tailor_id ?: null,
                'order_date' => $request->order_date,
                'delivery_date' => $request->delivery_date,
                'status' => 'pending',
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'urgent_charges' => $urgentCharges,
                'extra_charges' => $extraCharges,
                'is_urgent' => $request->boolean('is_urgent'),
                'total_amount' => $totalAmount,
                'paid_amount' => $request->paid_amount ?? 0,
                'remaining_amount' => $totalAmount - ($request->paid_amount ?? 0),
                'notes' => $request->notes,
                'style_options' => $request->input('style_options', []),
                'delivery_address' => $request->delivery_address,
                'payment_method' => $request->payment_method ?? 'cash',
                'created_by' => auth()->id(),
            ]);

            // Create order items
            foreach ($request->items as $item) {
                $design = Design::find($item['design_id']);
                $total = $item['quantity'] * $item['unit_price'];

                $order->items()->create([
                    'design_id' => $item['design_id'],
                    'design_name' => $design->name,
                    'category' => $design->category,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total' => $total,
                    'customization_notes' => $item['customization_notes'] ?? null,
                ]);
            }

            // Create status log
            $order->statusLogs()->create([
                'status' => 'pending',
                'notes' => 'Order created',
                'changed_by' => auth()->id(),
            ]);

            DB::commit();

            return redirect()->route('orders.show', $order)
                ->with('success', 'Order created successfully! Order #: ' . $orderNumber);

        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Error creating order: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified order.
     */
    public function show(Order $order)
    {
        $order->load(['customer', 'measurement', 'items.design', 'payments', 'statusLogs.changer']);
        return view('orders.show', compact('order'));
    }

    /**
     * Show the form for editing the specified order.
     */
    public function edit(Order $order)
    {
        if ($order->status == 'delivered' || $order->status == 'cancelled') {
            return redirect()->route('orders.index')
                ->with('error', 'Cannot edit delivered or cancelled orders!');
        }

        $customers = Customer::where('is_active', true)->get();
        $designs = Design::where('is_active', true)->get();
        return view('orders.edit', compact('order', 'customers', 'designs'));
    }

    /**
     * Update the specified order in storage.
     */
    public function update(Request $request, Order $order)
    {
        if ($order->status == 'delivered' || $order->status == 'cancelled') {
            return back()->with('error', 'Cannot update delivered or cancelled orders!');
        }

        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'order_date' => 'required|date',
            'items' => 'required|array|min:1',
        ]);

        DB::beginTransaction();

        try {
            // Calculate totals
            $subtotal = 0;
            foreach ($request->items as $item) {
                $subtotal += $item['quantity'] * $item['unit_price'];
            }

            $discount = $request->discount ?? 0;
            $tax = $request->tax ?? 0;
            $totalAmount = $subtotal - $discount + $tax;

            // Update order
            $order->update([
                'customer_id' => $request->customer_id,
                'measurement_id' => $request->measurement_id,
                'order_date' => $request->order_date,
                'delivery_date' => $request->delivery_date,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'total_amount' => $totalAmount,
                'remaining_amount' => $totalAmount - $order->paid_amount,
                'notes' => $request->notes,
                'delivery_address' => $request->delivery_address,
                'payment_method' => $request->payment_method ?? 'cash',
            ]);

            // Delete old items and create new
            $order->items()->delete();

            foreach ($request->items as $item) {
                $design = Design::find($item['design_id']);
                $total = $item['quantity'] * $item['unit_price'];

                $order->items()->create([
                    'design_id' => $item['design_id'],
                    'design_name' => $design->name,
                    'category' => $design->category,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total' => $total,
                    'customization_notes' => $item['customization_notes'] ?? null,
                ]);
            }

            DB::commit();

            return redirect()->route('orders.show', $order)
                ->with('success', 'Order updated successfully!');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Error updating order: ' . $e->getMessage());
        }
    }

    /**
     * Update order status.
     */
    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,cutting,stitching,quality_check,ready,delivered,cancelled',
        ]);

        $order->updateStatus($request->status, $request->notes);

        return redirect()->route('orders.show', $order)
            ->with('success', 'Order status updated to: ' . ucfirst(str_replace('_', ' ', $request->status)));
    }

    /**
     * Remove the specified order from storage.
     */
    public function destroy(Order $order)
    {
        if ($order->status != 'pending') {
            return back()->with('error', 'Cannot delete orders that are not pending!');
        }

        $order->delete();

        return redirect()->route('orders.index')
            ->with('success', 'Order deleted successfully!');
    }
}