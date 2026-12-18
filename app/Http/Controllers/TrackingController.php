<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\User;
use App\Services\BranchContext;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'A');
        $search = trim((string) $request->query('search', ''));
        $activeBranch = BranchContext::active();
        $today = Carbon::today();

        $baseQuery = Order::with(['customer', 'items', 'cuttingMaster', 'tailor', 'statusLogs.changer'])
            ->when($activeBranch, function ($q) use ($activeBranch) {
                $q->where(function ($sub) use ($activeBranch) {
                    $sub->where('branch_id', $activeBranch->id)->orWhereNull('branch_id');
                });
            });

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%")
                         ->orWhere('whatsapp_number', 'like', "%{$search}%");
                  });
            });
        }

        // A) Cutting
        $cuttingOrders = (clone $baseQuery)
            ->whereIn('status', [Order::STATUS_CONFIRMED, Order::STATUS_CUTTING])
            ->orderBy('delivery_date')
            ->get();

        // B) Tailor Ke Paas (With Tailor)
        $tailorOrders = (clone $baseQuery)
            ->where('status', Order::STATUS_STITCHING)
            ->orderBy('expected_return_date')
            ->get();

        // C) Under Work (Cutting + Stitching + Quality Check)
        $underWorkOrders = (clone $baseQuery)
            ->whereIn('status', [Order::STATUS_CUTTING, Order::STATUS_STITCHING, Order::STATUS_QUALITY_CHECK])
            ->latest('updated_at')
            ->get();

        // D) Ready Suits
        $readyOrders = (clone $baseQuery)
            ->where('status', Order::STATUS_READY)
            ->latest('ready_date')
            ->get();

        // E) Pending / Late
        $lateOrders = (clone $baseQuery)
            ->where(function ($q) use ($today) {
                $q->where('status', Order::STATUS_PENDING)
                  ->orWhere(function ($sub) use ($today) {
                      $sub->whereNotIn('status', [Order::STATUS_READY, Order::STATUS_DELIVERED, Order::STATUS_CANCELLED])
                          ->whereNotNull('delivery_date')
                          ->whereDate('delivery_date', '<', $today);
                  });
            })
            ->orderBy('delivery_date')
            ->get();

        // F) Tracking Search results
        $searchResults = $search !== ''
            ? (clone $baseQuery)->latest()->take(20)->get()
            : collect();

        $cuttingMasters = User::where('role', User::ROLE_CUTTING_MASTER)->where('is_active', true)->get();
        $tailors = User::where('role', User::ROLE_TAILOR)->where('is_active', true)->get();

        return view('tracking.index', compact(
            'tab',
            'search',
            'cuttingOrders',
            'tailorOrders',
            'underWorkOrders',
            'readyOrders',
            'lateOrders',
            'searchResults',
            'cuttingMasters',
            'tailors',
            'activeBranch'
        ));
    }

    public function assignStage(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => 'required|string',
            'cutting_master_id' => 'nullable|exists:users,id',
            'tailor_id' => 'nullable|exists:users,id',
            'cutting_date' => 'nullable|date',
            'tailor_assigned_date' => 'nullable|date',
            'expected_return_date' => 'nullable|date',
            'delay_reason' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:500',
        ]);

        $updates = [
            'status' => $validated['status'],
            'cutting_master_id' => $validated['cutting_master_id'] ?? $order->cutting_master_id,
            'tailor_id' => $validated['tailor_id'] ?? $order->tailor_id,
            'cutting_date' => $validated['cutting_date'] ?? $order->cutting_date,
            'tailor_assigned_date' => $validated['tailor_assigned_date'] ?? $order->tailor_assigned_date,
            'expected_return_date' => $validated['expected_return_date'] ?? $order->expected_return_date,
            'delay_reason' => $validated['delay_reason'] ?? $order->delay_reason,
        ];

        if ($validated['status'] === Order::STATUS_CUTTING && empty($updates['cutting_date'])) {
            $updates['cutting_date'] = now()->toDateString();
        }
        if ($validated['status'] === Order::STATUS_STITCHING && empty($updates['tailor_assigned_date'])) {
            $updates['tailor_assigned_date'] = now()->toDateString();
        }
        if ($validated['status'] === Order::STATUS_READY) {
            $updates['ready_date'] = now()->toDateString();
        }
        if ($validated['status'] === Order::STATUS_DELIVERED) {
            $updates['delivered_date'] = now()->toDateString();
        }

        $order->update($updates);

        OrderStatusLog::create([
            'order_id' => $order->id,
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? 'Stage updated from Main Tracking',
            'changed_by' => auth()->id(),
        ]);

        return back()->with('success', "Order {$order->order_number} updated to " . ucfirst(str_replace('_', ' ', $validated['status'])) . '.');
    }
}
