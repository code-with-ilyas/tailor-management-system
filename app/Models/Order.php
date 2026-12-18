<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'order_number',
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
        'is_urgent',
        'total_amount',
        'paid_amount',
        'remaining_amount',
        'notes',
        'style_options',
        'delivery_address',
        'payment_method',
        'created_by',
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
        'is_urgent' => 'boolean',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
        'style_options' => 'array',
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

    // Generate guaranteed unique order number
    public static function generateUniqueOrderNumber(): string
    {
        $maxId = (int) static::max('id');
        $next = $maxId + 1;

        do {
            $number = 'ORD-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
            $next++;
        } while (static::where('order_number', $number)->exists());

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

    // Update status with log
    public function updateStatus($newStatus, $notes = null)
    {
        $oldStatus = $this->status;
        
        $this->update(['status' => $newStatus]);
        
        OrderStatusLog::create([
            'order_id' => $this->id,
            'status' => $newStatus,
            'notes' => $notes,
            'changed_by' => auth()->id(),
        ]);
    }
}