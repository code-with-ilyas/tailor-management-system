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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OnlineBookingController extends Controller
{
    public function publicForm()
    {
        $branches = BranchContext::allActive();
        $activeBranch = BranchContext::active();

        return view('bookings.public', compact('branches', 'activeBranch'));
    }

    public function submitPublic(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('branches', 'id')->where('is_active', true)],
            'customer_name' => 'required|string|max:255',
            'phone' => 'required|string|max:50',
            'whatsapp_number' => 'nullable|string|max:50',
            'suit_type' => 'required|string|max:100',
            'fabric_choice' => 'nullable|string|max:255',
            'preferred_delivery_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
            'measurements' => 'nullable|array',
        ]);

        // Duplicate Booking Protection (same phone + suit_type within 10 minutes)
        $duplicate = OnlineBooking::where('phone', $validated['phone'])
            ->where('suit_type', $validated['suit_type'])
            ->where('status', 'pending')
            ->where('created_at', '>=', now()->subMinutes(10))
            ->first();

        if ($duplicate) {
            return back()->with('error', "A pending booking ({$duplicate->booking_code}) for this phone and suit type was already submitted recently.");
        }

        $booking = OnlineBooking::create([
            'branch_id' => $validated['branch_id'] ?? BranchContext::active()?->id,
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

        // Log Booking Confirmation Notification
        NotificationLog::create([
            'branch_id' => $booking->branch_id,
            'booking_id' => $booking->id,
            'channel' => 'whatsapp',
            'recipient' => $booking->whatsapp_number ?: $booking->phone,
            'event_type' => 'booking_confirmation',
            'message' => "Booking {$booking->booking_code} received for {$booking->suit_type}. Our team will confirm shortly.",
            'status' => 'sent',
        ]);

        return back()->with('success', "Booking submitted! Your Booking Code is {$booking->booking_code}.");
    }

    public function index(Request $request)
    {
        $bookings = OnlineBooking::with(['branch', 'convertedOrder'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $notificationLogs = NotificationLog::with('order')->latest()->take(20)->get();

        return view('bookings.index', compact('bookings', 'notificationLogs'));
    }

    public function approveAndConvert(OnlineBooking $booking)
    {
        if ($booking->converted_order_id || $booking->status === 'converted') {
            return back()->with('error', "Booking {$booking->booking_code} has already been converted to an order.");
        }

        DB::transaction(function () use ($booking) {
            $locked = OnlineBooking::lockForUpdate()->findOrFail($booking->id);
            if ($locked->converted_order_id) {
                throw new \RuntimeException('Already converted.');
            }

            $customer = Customer::firstOrCreate(
                ['phone' => $locked->phone],
                [
                    'branch_id' => $locked->branch_id,
                    'name' => $locked->customer_name,
                    'whatsapp_number' => $locked->whatsapp_number,
                    'is_active' => true,
                ]
            );

            $mData = $locked->measurements ?? [];
            $measurement = null;
            if (!empty(array_filter($mData))) {
                $measurement = Measurement::create([
                    'branch_id' => $locked->branch_id,
                    'customer_id' => $customer->id,
                    'name' => 'Online Booking (' . $locked->booking_code . ')',
                    'length' => $mData['length'] ?? null,
                    'chest' => $mData['chest'] ?? null,
                    'waist' => $mData['waist'] ?? null,
                    'shoulders' => $mData['shoulders'] ?? null,
                    'sleeves' => $mData['sleeves'] ?? null,
                    'collar' => $mData['collar'] ?? null,
                    'fabric_preference' => $locked->fabric_choice,
                ]);
            }

            $design = Design::where('is_active', true)->first();
            $price = $design?->price ?? 0;

            $order = Order::create([
                'branch_id' => $locked->branch_id,
                'order_number' => Order::generateUniqueOrderNumber(),
                'customer_id' => $customer->id,
                'measurement_id' => $measurement?->id,
                'order_date' => now()->toDateString(),
                'delivery_date' => $locked->preferred_delivery_date,
                'status' => Order::STATUS_CONFIRMED,
                'subtotal' => $price,
                'total_amount' => $price,
                'paid_amount' => 0,
                'remaining_amount' => $price,
                'notes' => "Converted from {$locked->booking_code} ({$locked->suit_type}). " . $locked->notes,
                'created_by' => auth()->id(),
            ]);

            if ($design) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'design_id' => $design->id,
                    'design_name' => $locked->suit_type . ' - ' . $design->name,
                    'category' => $design->category,
                    'quantity' => 1,
                    'unit_price' => $price,
                    'total' => $price,
                ]);
            }

            $locked->update([
                'status' => 'converted',
                'converted_order_id' => $order->id,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);
        });

        return back()->with('success', "Booking {$booking->booking_code} approved and converted into a Tailor Order!");
    }

    public function reject(OnlineBooking $booking)
    {
        if ($booking->converted_order_id) {
            return back()->with('error', 'Cannot reject an already converted booking.');
        }

        $booking->update(['status' => 'rejected']);

        return back()->with('success', "Booking {$booking->booking_code} rejected.");
    }

    public function logOrderNotification(Request $request, Order $order)
    {
        $eventType = $request->input('event_type', 'order_ready');
        $channel = $request->input('channel', 'whatsapp');

        // Duplicate-Send Prevention
        $alreadySent = NotificationLog::where('order_id', $order->id)
            ->where('event_type', $eventType)
            ->where('channel', $channel)
            ->where('created_at', '>=', now()->subHours(6))
            ->exists();

        if ($alreadySent) {
            return back()->with('error', "Duplicate prevented: {$eventType} via {$channel} was already sent recently for {$order->order_number}.");
        }

        $recipient = $order->customer->whatsapp_number ?: ($order->customer->phone ?? '');
        $msg = "Assalam-o-Alaikum {$order->customer->name}, your order {$order->order_number} is " . strtoupper(str_replace('_', ' ', $order->status)) . '.';

        NotificationLog::create([
            'branch_id' => $order->branch_id,
            'order_id' => $order->id,
            'channel' => $channel,
            'recipient' => $recipient,
            'event_type' => $eventType,
            'message' => $msg,
            'status' => 'sent',
            'sent_by' => auth()->id(),
        ]);

        return back()->with('success', "Notification logged for {$order->order_number}.");
    }

    public function notifications()
    {
        $notificationLogs = NotificationLog::with('order')->latest()->paginate(20);
        return view('bookings.notifications', compact('notificationLogs'));
    }
}
