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
            ->when($activeBranch, fn ($q) => $q->where('branch_id', $activeBranch->id));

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
            'status' => 'required|in:' . implode(',', array_keys(Order::getStatuses())),
            'cutting_master_id' => 'nullable|integer',
            'tailor_id' => 'nullable|integer',
            'cutting_date' => 'nullable|date',
            'tailor_assigned_date' => 'nullable|date',
            'expected_return_date' => 'nullable|date',
            'delay_reason' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:500',
        ]);

        foreach (['cutting_master_id' => User::ROLE_CUTTING_MASTER, 'tailor_id' => User::ROLE_TAILOR] as $field => $role) {
            if (!empty($validated[$field])
                && !User::where('id', $validated[$field])->where('role', $role)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    $field => 'The selected staff member is not available for this role.',
                ]);
            }
        }

        $extra = [
            'cutting_master_id' => $validated['cutting_master_id'] ?? $order->cutting_master_id,
            'tailor_id' => $validated['tailor_id'] ?? $order->tailor_id,
            'cutting_date' => $validated['cutting_date'] ?? $order->cutting_date,
            'tailor_assigned_date' => $validated['tailor_assigned_date'] ?? $order->tailor_assigned_date,
            'expected_return_date' => $validated['expected_return_date'] ?? $order->expected_return_date,
            'delay_reason' => $validated['delay_reason'] ?? $order->delay_reason,
        ];

        $order->transitionTo(
            $validated['status'],
            $validated['notes'] ?? 'Stage updated from Main Tracking',
            $extra
        );

        return back()->with('success', "Order {$order->order_number} updated to " . ucfirst(str_replace('_', ' ', $validated['status'])) . '.');
    }
}
