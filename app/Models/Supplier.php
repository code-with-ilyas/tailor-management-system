<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id', 'name', 'phone', 'email', 'address', 'balance', 'is_active',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function items()
    {
        return $this->hasMany(InventoryItem::class);
    }

    public function payments()
    {
        return $this->hasMany(SupplierPayment::class)->latest('paid_at')->latest('id');
    }

    public function stockTransactions()
    {
        return $this->hasMany(StockTransaction::class);
    }

    /** Total purchased from this supplier (stock-in value), in paisa. */
    public function purchasesPaisa(): int
    {
        return (int) $this->stockTransactions()
            ->withoutGlobalScopes()
            ->where('type', 'in')
            ->get(['total_cost'])
            ->sum(fn ($tx) => \App\Support\Money::toPaisa($tx->total_cost));
    }

    /** Total paid to this supplier, in paisa. */
    public function paidPaisa(): int
    {
        return (int) $this->payments()
            ->withoutGlobalScopes()
            ->get(['amount'])
            ->sum(fn ($p) => \App\Support\Money::toPaisa($p->amount));
    }

    /** Amount still owed (negative = advance held with supplier). */
    public function owedPaisa(): int
    {
        return $this->purchasesPaisa() - $this->paidPaisa();
    }

    /** Keep the stored balance column equal to purchases − payments. */
    public function syncBalance(): void
    {
        $this->forceFill(['balance' => \App\Support\Money::fromPaisa($this->owedPaisa())])->save();
    }
}
