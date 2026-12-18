<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'order_id',
        'design_id',
        'design_name',
        'category',
        'quantity',
        'unit_price',
        'total',
        'customization_notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    // Relationships
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function design()
    {
        return $this->belongsTo(Design::class);
    }

    // Get formatted unit price
    public function getFormattedUnitPriceAttribute()
    {
        return 'PKR ' . number_format($this->unit_price, 2);
    }

    // Get formatted total
    public function getFormattedTotalAttribute()
    {
        return 'PKR ' . number_format($this->total, 2);
    }
}