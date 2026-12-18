<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffPayout extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id', 'user_id', 'payout_type', 'suits_completed', 'amount', 'payout_date', 'notes', 'created_by',
    ];

    protected $casts = [
        'payout_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
