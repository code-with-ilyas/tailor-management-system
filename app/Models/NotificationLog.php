<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationLog extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'order_id',
        'booking_id',
        'channel',
        'recipient',
        'event_type',
        'message',
        'status',
        'sent_by',
        'action_url',
        'error',
        'sent_at',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function booking()
    {
        return $this->belongsTo(OnlineBooking::class, 'booking_id');
    }
}
