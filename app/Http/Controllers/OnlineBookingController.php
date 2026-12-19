<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Design;
use App\Models\Measurement;
use App\Models\NotificationLog;
use App\Models\OnlineBooking;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\BranchContext;
use App\Services\NotificationService;
use App\Services\StorefrontContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OnlineBookingController extends Controller
{
    public function publicForm()
    {
        $tenant = StorefrontContext::tenant();
        $branches = $tenant
            ? $tenant->branches()->where('is_active', true)->orderByDesc('is_main')->orderBy('display_order')->get()
            : BranchContext::allActive();
        $activeBranch = StorefrontContext::branch() ?: BranchContext::active();

        return view('bookings.public', compact('branches', 'activeBranch'));
    }

    public function submitPublic(Request $request)
    {
        $tenant = StorefrontContext::tenant();
        $branchRule = \Illuminate\Validation\Rule::exists('branches', 'id')
            ->where('is_active', true)
            ->when($tenant, fn ($rule) => $rule->where('tenant_id', $tenant->id));

        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', $branchRule],
            'customer_name' => 'required|string|max:255',
            'phone' => 'required|string|max:50',
            'whatsapp_number' => 'nullable|string|max:50',
            'suit_type' => 'required|string|max:100',
            'fabric_choice' => 'nullable|string|max:255',
            'preferred_delivery_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
            'measurements' => 'nullable|array',
        ]);

        $branch = !empty($validated['branch_id'])
            ? \App\Models\Branch::withoutGlobalScopes()
                ->where('id', $validated['branch_id'])
                ->when($tenant, fn ($q) => $q->where('tenant_id', $tenant->id))
                ->where('is_active', true)
                ->firstOrFail()
            : (StorefrontContext::branch() ?: BranchContext::active());

        // Duplicate Booking Protection (same shop + phone + suit_type within 10 minutes)
        $duplicate = OnlineBooking::withoutGlobalScopes()
            ->when($tenant, fn ($q) => $q->where('tenant_id', $tenant->id))
            ->where('phone', $validated['phone'])
            ->where('suit_type', $validated['suit_type'])
            ->where('status', 'pending')
            ->where('created_at', '>=', now()->subMinutes(10))
            ->first();

        if ($duplicate) {
            return back()->with('error', "A pending booking ({$duplicate->booking_code}) for this phone and suit type was already submitted recently.");
        }

        $booking = OnlineBooking::create([
            'tenant_id' => $tenant?->id ?? $branch?->tenant_id,
            'branch_id' => $branch?->id,
            'booking_code' => OnlineBooking::generateUniqueCode(),
            'customer_name' => $validated['customer_name'],
            'phone' => $validated['phone'],
            'whatsapp_number' => $validated['whatsapp_number'] ?? $validated['phone'],
            'suit_type' => $validated['suit_type'],
            'fabric_choice' => $validated['fabric_choice'] ?? null,
            'measurements' => $validated['measurements'] ?? [],
            'preferred_delivery_date' => $validated['preferred_delivery_date'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => 'pending',
        ]);

        NotificationService::bookingReceived($booking);

        return back()->with('success', "Booking submitted! Your Booking Code is {$booking->booking_code}.");
    }

    public function index(Request $request)
    {
        $bookings = OnlineBooking::with(['branch', 'convertedOrder'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = trim($request->search);
                $q->where(function ($inner) use ($search) {
                    $inner->where('booking_code', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('whatsapp_number', 'like', "%{$search}%")
                        ->orWhere('suit_type', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(5)
            ->withQueryString();

        $notificationLogs = NotificationLog::with('order')->latest()->paginate(5, ['*'], 'logs_page')->withQueryString();
        $designs = Design::where('is_active', true)->orderBy('name')->get();

        if ($request->ajax() || $request->boolean('ajax')) {
            return view('bookings._results', compact('bookings', 'designs'));
        }

        return view('bookings.index', compact('bookings', 'notificationLogs', 'designs'));
    }

    /** pending -> confirmed (customer notified). */
    public function confirm(OnlineBooking $booking)
    {
        if ($booking->status !== 'pending') {
            return back()->with('error', "Booking {$booking->booking_code} cannot be confirmed from status {$booking->status}.");
        }

        $booking->update(['status' => 'confirmed', 'approved_by' => auth()->id(), 'approved_at' => now()]);
        NotificationService::bookingConfirmed($booking);
        \App\Models\ActivityLog::record('confirm', 'bookings', "Booking {$booking->booking_code} confirmed.");

        return back()->with('success', "Booking {$booking->booking_code} confirmed. WhatsApp message is ready in Notifications.");
    }

    /** Match a design to the booked suit type (category or name), for pricing. */
    public static function matchDesign(OnlineBooking $booking): ?Design
    {
        $suit = trim($booking->suit_type);

        return Design::withoutGlobalScopes()
            ->where('tenant_id', $booking->tenant_id)
            ->where('is_active', true)
            ->where(function ($q) use ($suit) {
                $q->where('category', 'like', "%{$suit}%")
                  ->orWhere('name', 'like', "%{$suit}%");
            })
            ->orderBy('display_order')
            ->first()
            ?? Design::withoutGlobalScopes()
                ->where('tenant_id', $booking->tenant_id)
                ->where('is_active', true)
                ->orderBy('display_order')
                ->first();
    }

    public function approveAndConvert(Request $request, OnlineBooking $booking)
    {
        if ($booking->converted_order_id || $booking->status === 'converted') {
            return back()->with('error', "Booking {$booking->booking_code} has already been converted to an order.");
        }
        if (!in_array($booking->status, ['pending', 'confirmed'], true)) {
            return back()->with('error', "Booking {$booking->booking_code} cannot be converted from status {$booking->status}.");
        }

        $validated = $request->validate([
            'design_id' => 'nullable|integer',
            'unit_price' => 'nullable|numeric|min:0',
            'quantity' => 'nullable|integer|min:1|max:100',
        ]);

        // Plan monthly order limit
        $tenant = \App\Models\Tenant::find($booking->tenant_id);
        if ($tenant && !$tenant->canCreateOrder()) {
            return back()->with('error', 'Monthly order limit reached for your plan. Please upgrade to convert more bookings.');
        }

        $order = DB::transaction(function () use ($booking, $validated) {
            $locked = OnlineBooking::lockForUpdate()->findOrFail($booking->id);
            if ($locked->converted_order_id) {
                throw new \RuntimeException('Already converted.');
            }

            // Customer matched by phone within the booking's branch/tenant.
            $customer = Customer::where('phone', $locked->phone)
                ->when($locked->branch_id, fn ($q) => $q->where('branch_id', $locked->branch_id))
                ->first()
                ?? Customer::create([
                    'tenant_id' => $locked->tenant_id,
                    'branch_id' => $locked->branch_id,
                    'name' => $locked->customer_name,
                    'phone' => $locked->phone,
                    'whatsapp_number' => $locked->whatsapp_number,
                    'is_active' => true,
                ]);

            $mData = MeasurementController::sanitizeMeasurements($locked->measurements ?? []);
            $measurement = null;
            if (!empty($mData)) {
                $measurement = Measurement::create(array_merge($mData, [
                    'tenant_id' => $locked->tenant_id,
                    'branch_id' => $locked->branch_id,
                    'customer_id' => $customer->id,
                    'name' => 'Online Booking (' . $locked->booking_code . ')',
                    'fabric_preference' => $locked->fabric_choice,
                ]));
            }

            // Correct pricing: chosen design (or suit-type match) + price.
            $design = !empty($validated['design_id'])
                ? Design::withoutGlobalScopes()
                    ->where('tenant_id', $locked->tenant_id)
                    ->where('is_active', true)
                    ->find($validated['design_id'])
                : self::matchDesign($locked);
            $quantity = (int) ($validated['quantity'] ?? 1);
            $unitPrice = isset($validated['unit_price']) && $validated['unit_price'] !== null
                ? \App\Support\Money::fromPaisa(\App\Support\Money::toPaisa($validated['unit_price']))
                : ($design?->price ?? '0.00');
            $total = \App\Support\Money::lineTotal($quantity, $unitPrice);

            $order = Order::create([
                'tenant_id' => $locked->tenant_id,
                'branch_id' => $locked->branch_id,
                'order_number' => Order::generateUniqueOrderNumber(),
                'customer_id' => $customer->id,
                'measurement_id' => $measurement?->id,
                'order_date' => now()->toDateString(),
                'delivery_date' => $locked->preferred_delivery_date,
                'status' => Order::STATUS_CONFIRMED,
                'subtotal' => $total,
                'total_amount' => $total,
                'paid_amount' => 0,
                'remaining_amount' => $total,
                'notes' => "Converted from {$locked->booking_code} ({$locked->suit_type}). " . $locked->notes,
                'created_by' => auth()->id(),
            ]);

            OrderItem::create([
                'tenant_id' => $locked->tenant_id,
                'order_id' => $order->id,
                'design_id' => $design?->id,
                'design_name' => $locked->suit_type . ($design ? ' - ' . $design->name : ''),
                'category' => $design?->category ?? $locked->suit_type,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total' => $total,
            ]);

            $order->statusLogs()->create([
                'tenant_id' => $locked->tenant_id,
                'status' => Order::STATUS_CONFIRMED,
                'notes' => "Converted from booking {$locked->booking_code}",
                'changed_by' => auth()->id(),
            ]);

            $locked->update([
                'status' => 'converted',
                'converted_order_id' => $order->id,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            return $order;
        });

        $booking->refresh();
        NotificationService::bookingConfirmed($booking);
        \App\Models\ActivityLog::record('convert', 'bookings', "Booking {$booking->booking_code} converted to order {$order->order_number}.");

        return back()->with('success', "Booking {$booking->booking_code} converted into order {$order->order_number}!");
    }

    public function reject(OnlineBooking $booking)
    {
        if ($booking->converted_order_id) {
            return back()->with('error', 'Cannot cancel an already converted booking.');
        }

        $booking->update(['status' => 'cancelled']);
        \App\Models\ActivityLog::record('cancel', 'bookings', "Booking {$booking->booking_code} cancelled.");

        return back()->with('success', "Booking {$booking->booking_code} cancelled.");
    }

    /** Send (or queue) a WhatsApp update for an order — honest statuses. */
    public function logOrderNotification(Request $request, Order $order)
    {
        $validated = $request->validate([
            'event_type' => 'nullable|in:order_ready,order_delivered,payment_received,order_update',
        ]);
        $eventType = $validated['event_type'] ?? 'order_ready';

        $alreadyQueued = NotificationLog::where('order_id', $order->id)
            ->where('event_type', $eventType)
            ->where('channel', 'whatsapp')
            ->whereIn('status', ['queued', 'sent'])
            ->where('created_at', '>=', now()->subHours(6))
            ->exists();

        if ($alreadyQueued) {
            return back()->with('error', "A {$eventType} WhatsApp message was already prepared recently for {$order->order_number}. Open it from Notifications.");
        }

        match ($eventType) {
            'order_ready' => NotificationService::orderReady($order),
            'order_delivered' => NotificationService::orderDelivered($order),
            default => NotificationService::orderStatusChanged($order, $order->status),
        };

        $log = NotificationLog::where('order_id', $order->id)
            ->where('event_type', $eventType)->latest()->first();

        if ($log?->action_url && $log->status === 'queued') {
            return redirect()->away($log->action_url);
        }

        return back()->with('success', "Notification prepared for {$order->order_number} (status: {$log?->status}).");
    }

    public function markNotificationSent(NotificationLog $log)
    {
        NotificationService::markSent($log);

        return back()->with('success', 'Notification marked as sent.');
    }

    public function notifications()
    {
        $notificationLogs = NotificationLog::with('order')->latest()->paginate(5);
        return view('bookings.notifications', compact('notificationLogs'));
    }
}
