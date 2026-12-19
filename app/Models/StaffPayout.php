<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffPayout extends Model
{
    use HasFactory;
    use BelongsToTenant;

    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';

    protected $fillable = [
        'tenant_id',
        'branch_id', 'user_id', 'order_id', 'payout_type', 'status', 'suits_completed',
        'amount', 'commission_rate', 'commission_base', 'payout_date', 'paid_at', 'notes', 'created_by',
    ];

    protected $casts = [
        'payout_date' => 'date',
        'paid_at' => 'datetime',
        'amount' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'commission_base' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
