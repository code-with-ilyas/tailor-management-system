<?php

namespace App\Services;

use App\Models\NotificationLog;
use App\Models\OnlineBooking;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ShopSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/**
 * Honest customer notifications.
 *
 * Channels:
 *  - WhatsApp (wa.me link): always available. Creates a "queued" log with
 *    a ready-to-open wa.me link; staff tap it and the message opens in
 *    WhatsApp. Status only becomes "sent" when staff mark it sent, or
 *    when the Meta Cloud API actually delivers it.
 *  - WhatsApp Cloud API: only when whatsapp_api_token +
 *    whatsapp_phone_number_id are configured in Shop Settings.
 *  - Email: Laravel mail (log driver is safe in dev; SMTP in production).
 *
 * Status vocabulary: queued | sent | failed | skipped-no-config.
 * A log is NEVER marked sent unless a real dispatch happened.
 */
class NotificationService
{
    /** Normalize a Pakistani phone number to international digits (92...). */
    public static function normalizePhone(?string $phone): ?string
    {
        if (!$phone) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($digits, '0092')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '0')) {
            $digits = '92' . substr($digits, 1);
        }
        if (str_starts_with($digits, '3') && strlen($digits) === 10) {
            $digits = '92' . $digits;
        }

        return strlen($digits) >= 11 ? $digits : null;
    }

    public static function whatsappLink(?string $phone, string $message): ?string
    {
        $number = self::normalizePhone($phone);
        if (!$number) {
            return null;
        }

        return 'https://wa.me/' . $number . '?text=' . rawurlencode($message);
    }

    public static function shopName(?int $branchId = null): string
    {
        $branch = $branchId ? \App\Models\Branch::withoutGlobalScopes()->find($branchId) : null;

        return $branch?->name ?? ShopSetting::getValue('shop_name', 'Bespoke Tailor', $branchId);
    }

    // ------------------------------------------------------------- events

    public static function orderStatusChanged(Order $order, string $newStatus): void
    {
        if ($newStatus === Order::STATUS_READY) {
            self::orderReady($order);
        } elseif ($newStatus === Order::STATUS_DELIVERED) {
            self::orderDelivered($order);
        }
    }

    public static function orderReady(Order $order): void
    {
        $order->loadMissing('customer');
        $remaining = \App\Support\Money::format($order->remaining_amount);
        $message = "Assalam-o-Alaikum {$order->customer?->name}, your order {$order->order_number} is READY for pickup at "
            . self::shopName($order->branch_id) . ". Remaining amount: {$remaining}. "
            . "Track anytime with your Tracking ID: {$order->tracking_code}. Thank you!";

        self::dispatch($order, 'order_ready', $message);
    }

    public static function orderDelivered(Order $order): void
    {
        $order->loadMissing('customer');
        $message = "Assalam-o-Alaikum {$order->customer?->name}, your order {$order->order_number} has been delivered. "
            . 'Thank you for choosing ' . self::shopName($order->branch_id) . '!';

        self::dispatch($order, 'order_delivered', $message);
    }

    public static function paymentReceived(Payment $payment): void
    {
        $payment->loadMissing(['order.customer', 'customer']);
        $order = $payment->order;
        if (!$order) {
            return;
        }
        $amount = \App\Support\Money::format($payment->amount);
        $remaining = \App\Support\Money::format($order->remaining_amount);
        $message = "Assalam-o-Alaikum {$order->customer?->name}, payment of {$amount} received for order {$order->order_number}. "
            . "Remaining balance: {$remaining}. — " . self::shopName($order->branch_id);

        self::dispatch($order, 'payment_received', $message);
    }

    public static function bookingReceived(OnlineBooking $booking): void
    {
        $message = "Assalam-o-Alaikum {$booking->customer_name}, your booking {$booking->booking_code} for {$booking->suit_type} has been received at "
            . self::shopName($booking->branch_id) . '. Our team will confirm shortly.';

        self::dispatchBooking($booking, 'booking_received', $message);
    }

    public static function bookingConfirmed(OnlineBooking $booking): void
    {
        $orderNo = $booking->convertedOrder?->order_number;
        $message = "Assalam-o-Alaikum {$booking->customer_name}, your booking {$booking->booking_code} is CONFIRMED"
            . ($orderNo ? " and converted to order {$orderNo}" : '') . ' at ' . self::shopName($booking->branch_id) . '.';

        self::dispatchBooking($booking, 'booking_confirmed', $message);
    }

    // ------------------------------------------------------------ dispatch

    protected static function dispatch(Order $order, string $event, string $message): void
    {
        $order->loadMissing('customer');
        $phone = $order->customer?->whatsapp_number ?: ($order->customer?->phone ?? $order->guest_phone);
        $email = $order->customer?->email ?? $order->guest_email;

        self::sendWhatsApp($phone, $message, [
            'tenant_id' => $order->tenant_id,
            'branch_id' => $order->branch_id,
            'order_id' => $order->id,
            'event_type' => $event,
        ]);

        self::sendEmail($email, $event, $message, [
            'tenant_id' => $order->tenant_id,
            'branch_id' => $order->branch_id,
            'order_id' => $order->id,
        ]);
    }

    protected static function dispatchBooking(OnlineBooking $booking, string $event, string $message): void
    {
        $phone = $booking->whatsapp_number ?: $booking->phone;

        self::sendWhatsApp($phone, $message, [
            'tenant_id' => $booking->tenant_id,
            'branch_id' => $booking->branch_id,
            'booking_id' => $booking->id,
            'order_id' => $booking->converted_order_id,
            'event_type' => $event,
        ]);
    }

    protected static function sendWhatsApp(?string $phone, string $message, array $refs): void
    {
        $branchId = $refs['branch_id'] ?? null;
        $number = self::normalizePhone($phone);
        $link = self::whatsappLink($phone, $message);

        $log = NotificationLog::create(array_merge($refs, [
            'channel' => 'whatsapp',
            'recipient' => $number ?? (string) $phone,
            'message' => $message,
            'status' => 'queued',
            'action_url' => $link,
            'sent_by' => auth()->id(),
        ]));

        if (!$number) {
            $log->update(['status' => 'failed', 'error' => 'No valid WhatsApp number for this customer.']);
            return;
        }

        $token = ShopSetting::getValue('whatsapp_api_token', null, $branchId);
        $phoneNumberId = ShopSetting::getValue('whatsapp_phone_number_id', null, $branchId);

        if (!$token || !$phoneNumberId) {
            // No API configured: the wa.me link is the delivery path.
            // Status stays "queued" until staff open the link / mark sent.
            return;
        }

        try {
            $response = Http::withToken($token)
                ->timeout(15)
                ->post("https://graph.facebook.com/v21.0/{$phoneNumberId}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $number,
                    'type' => 'text',
                    'text' => ['body' => $message],
                ]);

            if ($response->successful()) {
                $log->update(['status' => 'sent', 'sent_at' => now()]);
            } else {
                $log->update(['status' => 'failed', 'error' => 'WhatsApp API error: ' . $response->status()]);
            }
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed', 'error' => 'WhatsApp API unreachable: ' . $e->getMessage()]);
        }
    }

    protected static function sendEmail(?string $email, string $event, string $message, array $refs): void
    {
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return; // no email on file — nothing to log
        }

        $enabled = ShopSetting::getValue('notify_email_enabled', '1', $refs['branch_id'] ?? null);
        if ((string) $enabled === '0') {
            NotificationLog::create(array_merge($refs, [
                'channel' => 'email',
                'recipient' => $email,
                'event_type' => $event,
                'message' => $message,
                'status' => 'skipped-no-config',
                'error' => 'Email notifications are disabled in Shop Settings.',
                'sent_by' => auth()->id(),
            ]));
            return;
        }

        $log = NotificationLog::create(array_merge($refs, [
            'channel' => 'email',
            'recipient' => $email,
            'event_type' => $event,
            'message' => $message,
            'status' => 'queued',
            'sent_by' => auth()->id(),
        ]));

        try {
            $subject = self::shopName($refs['branch_id'] ?? null) . ' — ' . ucwords(str_replace('_', ' ', $event));
            Mail::raw($message, function ($mail) use ($email, $subject) {
                $mail->to($email)->subject($subject);
            });
            $log->update(['status' => 'sent', 'sent_at' => now()]);
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed', 'error' => 'Mail failed: ' . $e->getMessage()]);
        }
    }

    /** Staff confirmed the wa.me message was actually sent. */
    public static function markSent(NotificationLog $log): void
    {
        $log->update(['status' => 'sent', 'sent_at' => now(), 'sent_by' => auth()->id()]);
    }
}
