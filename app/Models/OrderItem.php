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
        'inventory_item_id',
        'fabric_quantity',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'total' => 'decimal:2',
        'fabric_quantity' => 'decimal:2',
    ];

    /** Total stock this line consumes (per-unit fabric qty × suits). */
    public function stockRequired(): float
    {
        if (!$this->inventory_item_id || !$this->fabric_quantity) {
            return 0.0;
        }

        return round((float) $this->fabric_quantity * (int) $this->quantity, 2);
    }

    // Relationships
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function design()
    {
        return $this->belongsTo(Design::class);
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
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