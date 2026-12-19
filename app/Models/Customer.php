<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Customer extends Authenticatable
{
    use HasFactory, Notifiable;
    use BelongsToTenant;

    protected $table = 'customers';

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'name',
        'email',
        'phone',
        'whatsapp_number',
        'address',
        'city',
        'notes',
        'opening_balance',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
    ];

    // Relationships
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function measurements()
    {
        return $this->hasMany(Measurement::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    // Get default measurement
    public function defaultMeasurement()
    {
        return $this->hasOne(Measurement::class)->where('is_default', true);
    }

    // Get total orders count
    public function getTotalOrdersAttribute()
    {
        return $this->orders()->count();
    }

    // Get total spent
    public function getTotalSpentAttribute()
    {
        return $this->orders()->sum('total_amount');
    }

    // Get pending balance from the single ledger source of truth.
    public function getPendingBalanceAttribute()
    {
        return \App\Support\Money::fromPaisa(app(\App\Services\CustomerLedgerService::class)->outstandingPaisa($this));
    }

    public function getLedgerBalanceAttribute()
    {
        return app(\App\Services\CustomerLedgerService::class)->balance($this);
    }

    public function getAdvanceBalanceAttribute()
    {
        return \App\Support\Money::fromPaisa(app(\App\Services\CustomerLedgerService::class)->advancePaisa($this));
    }
}