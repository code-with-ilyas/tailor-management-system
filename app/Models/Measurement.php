<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Measurement extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'customer_id',
        'name',
        'is_default',
        'chest',
        'waist',
        'hip',
        'length',
        'shoulders',
        'sleeves',
        'armhole',
        'neck',
        'collar',
        'bicep',
        'wrist',
        'inseam',
        'outseam',
        'shalwar_length',
        'bottom',
        'pant_length',
        'thigh',
        'knee',
        'notes',
        'fabric_preference',
        'style_options',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'style_options' => 'array',
        'chest' => 'decimal:1',
        'waist' => 'decimal:1',
        'hip' => 'decimal:1',
        'length' => 'decimal:1',
        'shoulders' => 'decimal:1',
        'sleeves' => 'decimal:1',
        'armhole' => 'decimal:1',
        'neck' => 'decimal:1',
        'bicep' => 'decimal:1',
        'wrist' => 'decimal:1',
        'inseam' => 'decimal:1',
        'outseam' => 'decimal:1',
        'thigh' => 'decimal:1',
        'knee' => 'decimal:1',
    ];

    // Relationships
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    // Get full measurement as text
    public function getFullMeasurementsAttribute()
    {
        $measurements = [];
        
        if ($this->chest) $measurements[] = "Chest: {$this->chest}\"";
        if ($this->waist) $measurements[] = "Waist: {$this->waist}\"";
        if ($this->hip) $measurements[] = "Hip: {$this->hip}\"";
        if ($this->length) $measurements[] = "Length: {$this->length}\"";
        if ($this->shoulders) $measurements[] = "Shoulders: {$this->shoulders}\"";
        if ($this->sleeves) $measurements[] = "Sleeves: {$this->sleeves}\"";
        
        return implode(' | ', $measurements);
    }
}