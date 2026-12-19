<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderStatusLog extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'order_id',
        'status',
        'notes',
        'changed_by',
    ];

    // Relationships
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function changer()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    // Get status label
    public function getStatusLabelAttribute()
    {
        return Order::getStatuses()[$this->status] ?? ucfirst($this->status);
    }

    // Get formatted created at
    public function getFormattedCreatedAtAttribute()
    {
        return $this->created_at->format('d M Y h:i A');
    }
}