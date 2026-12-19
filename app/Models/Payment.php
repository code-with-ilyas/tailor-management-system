<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'order_id',
        'customer_id',
        'amount',
        'payment_date',
        'payment_method',
        'payment_type',
        'transaction_id',
        'reference_no',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date',
    ];

    /** Stable human receipt number, e.g. RCV-0042. */
    public function getReceiptNumberAttribute(): string
    {
        return 'RCV-' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    // Payment methods
    const METHOD_CASH = 'cash';
    const METHOD_CARD = 'card';
    const METHOD_ONLINE = 'online';

    public static function getPaymentMethods()
    {
        return [
            self::METHOD_CASH => 'Cash',
            self::METHOD_CARD => 'Card',
            self::METHOD_ONLINE => 'Online',
        ];
    }

    // Relationships
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Get formatted amount
    public function getFormattedAmountAttribute()
    {
        $symbol = \App\Services\BranchContext::active()?->currency_symbol ?? 'PKR';
        return $symbol . ' ' . number_format($this->amount, 2);
    }

    // Get payment method badge
    public function getPaymentMethodBadgeAttribute()
    {
        $colors = [
            self::METHOD_CASH => 'bg-green-100 text-green-800',
            self::METHOD_CARD => 'bg-blue-100 text-blue-800',
            self::METHOD_ONLINE => 'bg-purple-100 text-purple-800',
        ];

        $labels = [
            self::METHOD_CASH => 'Cash',
            self::METHOD_CARD => 'Card',
            self::METHOD_ONLINE => 'Online',
        ];

        return [
            'color' => $colors[$this->payment_method] ?? 'bg-gray-100 text-gray-800',
            'label' => $labels[$this->payment_method] ?? ucfirst($this->payment_method),
        ];
    }
}