<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OnlineBooking extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'booking_code',
        'customer_name',
        'phone',
        'whatsapp_number',
        'suit_type',
        'fabric_choice',
        'measurements',
        'preferred_delivery_date',
        'notes',
        'status',
        'converted_order_id',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'measurements' => 'array',
        'preferred_delivery_date' => 'date',
        'approved_at' => 'datetime',
    ];

    public static function generateUniqueCode(): string
    {
        $next = (int) static::max('id') + 1;
        do {
            $code = 'BK-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
            $next++;
        } while (static::where('booking_code', $code)->exists());

        return $code;
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function convertedOrder()
    {
        return $this->belongsTo(Order::class, 'converted_order_id');
    }
}
