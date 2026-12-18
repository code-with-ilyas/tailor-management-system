<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashClosing extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id', 'closing_date', 'opening_cash', 'cash_received', 'cash_expenses', 'expected_closing', 'actual_cash', 'difference', 'notes', 'closed_by',
    ];

    protected $casts = [
        'closing_date' => 'date',
        'opening_cash' => 'decimal:2',
        'cash_received' => 'decimal:2',
        'cash_expenses' => 'decimal:2',
        'expected_closing' => 'decimal:2',
        'actual_cash' => 'decimal:2',
        'difference' => 'decimal:2',
    ];
}
