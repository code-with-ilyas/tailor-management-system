<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'order_number',
        'tracking_code',
        'customer_id',
        'measurement_id',
        'cutting_master_id',
        'tailor_id',
        'order_date',
        'delivery_date',
        'cutting_date',
        'tailor_assigned_date',
        'expected_return_date',
        'ready_date',
        'delivered_date',
        'status',
        'delay_reason',
        'subtotal',
        'discount',
        'tax',
        'urgent_charges',
        'extra_charges',
        'delivery_fee',
        'is_urgent',
        'total_amount',
        'paid_amount',
        'remaining_amount',
        'notes',
        'style_options',
        'delivery_address',
        'payment_method',
        'stripe_session_id',
        'guest_name',
        'guest_email',
        'guest_phone',
        'created_by',
        'stock_consumed_at',
    ];

    protected $casts = [
        'order_date' => 'date',
        'delivery_date' => 'date',
        'cutting_date' => 'date',
        'tailor_assigned_date' => 'date',
        'expected_return_date' => 'date',
        'ready_date' => 'date',
        'delivered_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax' => 'decimal:2',
        'urgent_charges' => 'decimal:2',
        'extra_charges' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'is_urgent' => 'boolean',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
        'style_options' => 'array',
        'stock_consumed_at' => 'datetime',
    ];

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_CUTTING = 'cutting';
    const STATUS_STITCHING = 'stitching';
    const STATUS_QUALITY_CHECK = 'quality_check';
    const STATUS_READY = 'ready';
    const STATUS_DELIVERED = 'delivered';
    const STATUS_CANCELLED = 'cancelled';

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (empty($order->tracking_code)) {
                $order->tracking_code = static::generateTrackingCode();
            }
        });
    }

    /**
     * Unguessable public tracking code, e.g. TRK-7K9X2P4M. The alphabet
     * avoids look-alike characters (0/O, 1/I/L) so customers can type it
     * from a printed invoice without mistakes.
     */
    public static function generateTrackingCode(): string
    {
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

        do {
            $code = 'TRK-';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::withoutGlobalScopes()->where('tracking_code', $code)->exists());

        return $code;
    }

    /** Accept "TRK-7K9X2P4M", "7k9x2p4m", " TRK 7K9X2P4M " etc. */
    public static function normalizeTrackingCode(?string $input): ?string
    {
        $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $input));

        if (str_starts_with($clean, 'TRK')) {
            $clean = substr($clean, 3);
        }

        return $clean === '' ? null : 'TRK-' . $clean;
    }

    // Generate guaranteed unique order number
    public static function generateUniqueOrderNumber(): string
    {
        // Order numbers are globally unique, so generation must ignore
        // tenant scoping (a scoped max/exists would collide across shops).
        $maxId = (int) static::withoutGlobalScopes()->max('id');
        $next = $maxId + 1;

        do {
            $number = 'ORD-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
            $next++;
        } while (static::withoutGlobalScopes()->where('order_number', $number)->exists());

        return $number;
    }

    // All statuses
    public static function getStatuses()
    {
        return [
            self::STATUS_PENDING => 'Pending',
            self::STATUS_CONFIRMED => 'Confirmed',
            self::STATUS_CUTTING => 'Cutting',
            self::STATUS_STITCHING => 'Stitching',
            self::STATUS_QUALITY_CHECK => 'Quality Check',
            self::STATUS_READY => 'Ready',
            self::STATUS_DELIVERED => 'Delivered',
            self::STATUS_CANCELLED => 'Cancelled',
        ];
    }

    // Get status badge color
    public function getStatusBadgeAttribute()
    {
        $colors = [
            self::STATUS_PENDING => 'bg-yellow-100 text-yellow-800',
            self::STATUS_CONFIRMED => 'bg-blue-100 text-blue-800',
            self::STATUS_CUTTING => 'bg-purple-100 text-purple-800',
            self::STATUS_STITCHING => 'bg-indigo-100 text-indigo-800',
            self::STATUS_QUALITY_CHECK => 'bg-pink-100 text-pink-800',
            self::STATUS_READY => 'bg-green-100 text-green-800',
            self::STATUS_DELIVERED => 'bg-gray-100 text-gray-800',
            self::STATUS_CANCELLED => 'bg-red-100 text-red-800',
        ];

        return $colors[$this->status] ?? 'bg-gray-100 text-gray-800';
    }

    // Relationships
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function cuttingMaster()
    {
        return $this->belongsTo(User::class, 'cutting_master_id');
    }

    public function tailor()
    {
        return $this->belongsTo(User::class, 'tailor_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function measurement()
    {
        return $this->belongsTo(Measurement::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function statusLogs()
    {
        return $this->hasMany(OrderStatusLog::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Allowed status transitions (forward flow + one-step rework + cancel). */
    public const TRANSITIONS = [
        self::STATUS_PENDING => [self::STATUS_CONFIRMED, self::STATUS_CUTTING, self::STATUS_CANCELLED],
        self::STATUS_CONFIRMED => [self::STATUS_CUTTING, self::STATUS_PENDING, self::STATUS_CANCELLED],
        self::STATUS_CUTTING => [self::STATUS_STITCHING, self::STATUS_CONFIRMED, self::STATUS_CANCELLED],
        self::STATUS_STITCHING => [self::STATUS_QUALITY_CHECK, self::STATUS_CUTTING, self::STATUS_CANCELLED],
        self::STATUS_QUALITY_CHECK => [self::STATUS_READY, self::STATUS_STITCHING, self::STATUS_CANCELLED],
        self::STATUS_READY => [self::STATUS_DELIVERED, self::STATUS_QUALITY_CHECK, self::STATUS_CANCELLED],
        self::STATUS_DELIVERED => [],
        self::STATUS_CANCELLED => [],
    ];

    public function canTransitionTo(string $newStatus): bool
    {
        if ($newStatus === $this->status) {
            return true; // assignment-only updates keep the same status
        }
        return in_array($newStatus, self::TRANSITIONS[$this->status] ?? [], true);
    }

    /**
     * Move the order to a new status, enforcing transition rules, stamping
     * stage dates, and writing the audit log with the acting user.
     *
     * @throws \Illuminate\Validation\ValidationException on an illegal jump
     */
    public function transitionTo(string $newStatus, ?string $notes = null, array $extra = []): void
    {
        if (!array_key_exists($newStatus, self::getStatuses())) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'status' => 'Invalid order status.',
            ]);
        }

        if (!$this->canTransitionTo($newStatus)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'status' => "Order cannot move from {$this->status} to {$newStatus}.",
            ]);
        }

        $updates = array_merge($extra, ['status' => $newStatus]);
        $today = now()->toDateString();
        if ($newStatus === self::STATUS_CUTTING && empty($this->cutting_date)) {
            $updates['cutting_date'] = $today;
        }
        if ($newStatus === self::STATUS_STITCHING && empty($this->tailor_assigned_date)) {
            $updates['tailor_assigned_date'] = $today;
        }
        if ($newStatus === self::STATUS_READY) {
            $updates['ready_date'] = $today;
        }
        if ($newStatus === self::STATUS_DELIVERED) {
            $updates['delivered_date'] = $today;
        }

        $changed = $newStatus !== $this->status;

        \Illuminate\Support\Facades\DB::transaction(function () use ($newStatus, $updates, $changed, $notes) {
            // Fabric leaves inventory when cutting starts; a shortage
            // blocks the transition with a clear message.
            if ($newStatus === self::STATUS_CUTTING) {
                \App\Services\StockService::consumeForOrder($this);
            }
            if ($newStatus === self::STATUS_CANCELLED) {
                \App\Services\StockService::releaseForOrder($this);
            }

            $this->update($updates);

            if ($changed) {
                OrderStatusLog::create([
                    'tenant_id' => $this->tenant_id,
                    'order_id' => $this->id,
                    'status' => $newStatus,
                    'notes' => $notes,
                    'changed_by' => auth()->id(),
                ]);
            }
        });

        if ($changed) {
            if ($newStatus === self::STATUS_DELIVERED) {
                app(\App\Services\CommissionService::class)->applyForDeliveredOrder($this->fresh());
            }
            \App\Services\NotificationService::orderStatusChanged($this->fresh(), $newStatus);
            \App\Models\ActivityLog::record('status', 'orders', "Order {$this->order_number} moved to {$newStatus}.");
        }
    }

    // Backwards-compatible wrapper.
    public function updateStatus($newStatus, $notes = null)
    {
        $this->transitionTo($newStatus, $notes);
    }

    /** Recompute total from components in integer paisa. */
    public function recalculateTotal(): string
    {
        $paisa = \App\Support\Money::toPaisa($this->subtotal)
            - \App\Support\Money::toPaisa($this->discount)
            + \App\Support\Money::toPaisa($this->tax)
            + \App\Support\Money::toPaisa($this->urgent_charges)
            + \App\Support\Money::toPaisa($this->extra_charges)
            + \App\Support\Money::toPaisa($this->delivery_fee ?? 0);

        return \App\Support\Money::fromPaisa(max($paisa, 0));
    }

    /**
     * Single source of truth for money: paid = SUM(payments),
     * remaining = max(total - paid, 0). Overpayment stays as advance credit.
     */
    public function syncPaymentTotals(): void
    {
        $paidPaisa = 0;
        foreach ($this->payments()->pluck('amount') as $amount) {
            $paidPaisa += \App\Support\Money::toPaisa($amount);
        }
        $totalPaisa = \App\Support\Money::toPaisa($this->total_amount);

        $this->forceFill([
            'paid_amount' => \App\Support\Money::fromPaisa($paidPaisa),
            'remaining_amount' => \App\Support\Money::fromPaisa(max($totalPaisa - $paidPaisa, 0)),
        ])->saveQuietly();
    }

    public function getAdvanceAmountAttribute(): string
    {
        return \App\Support\Money::advance($this->total_amount, $this->paid_amount);
    }

    public function getPaymentStatusAttribute(): string
    {
        if (\App\Support\Money::toPaisa($this->remaining_amount) <= 0) {
            return 'paid';
        }
        return \App\Support\Money::toPaisa($this->paid_amount) > 0 ? 'partial' : 'unpaid';
    }
}