<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Single source of truth for customer baqaya.
 *
 * Balance = opening balance + non-cancelled order totals - payments.
 * Aging allocates credits FIFO: opening balance first, then oldest orders.
 * All arithmetic is integer paisa through Money.
 */
class CustomerLedgerService
{
    public function balancePaisa(Customer $customer, ?int $branchId = null): int
    {
        $row = $this->row($customer, $branchId);

        return $row['balance_paisa'];
    }

    public function balance(Customer $customer, ?int $branchId = null): string
    {
        return Money::fromPaisa($this->balancePaisa($customer, $branchId));
    }

    public function outstandingPaisa(Customer $customer, ?int $branchId = null): int
    {
        return max($this->balancePaisa($customer, $branchId), 0);
    }

    public function advancePaisa(Customer $customer, ?int $branchId = null): int
    {
        return max(-$this->balancePaisa($customer, $branchId), 0);
    }

    /**
     * @return array<string,mixed>
     */
    public function row(Customer $customer, ?int $branchId = null, ?Carbon $asOf = null): array
    {
        $asOf = ($asOf ?: now())->copy()->startOfDay();

        $orders = Order::withoutGlobalScopes()
            ->where('tenant_id', $customer->tenant_id)
            ->where('customer_id', $customer->id)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('order_date')
            ->orderBy('id')
            ->get();

        $payments = Payment::withoutGlobalScopes()
            ->where('tenant_id', $customer->tenant_id)
            ->where('customer_id', $customer->id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get();

        return $this->computeRow($customer, $orders, $payments, $branchId, $asOf);
    }

    /**
     * @param  Collection<int,Order>  $orders
     * @param  Collection<int,Payment>  $payments
     * @return array<string,mixed>
     */
    private function computeRow(Customer $customer, Collection $orders, Collection $payments, ?int $branchId, Carbon $asOf): array
    {
        $openingPaisa = Money::toPaisa($customer->opening_balance ?? 0);
        if ($branchId && (int) $customer->branch_id !== $branchId) {
            // A branch report should not pull another branch's opening baqaya.
            $openingPaisa = 0;
        }

        $billedPaisa = 0;
        foreach ($orders as $order) {
            $billedPaisa += Money::toPaisa($order->total_amount);
        }

        $paidPaisa = 0;
        foreach ($payments as $payment) {
            $paidPaisa += Money::toPaisa($payment->amount);
        }

        $balancePaisa = $openingPaisa + $billedPaisa - $paidPaisa;

        $debits = collect();
        if ($openingPaisa > 0) {
            $debits->push([
                'date' => Carbon::parse($customer->created_at ?: $asOf)->startOfDay(),
                'amount_paisa' => $openingPaisa,
                'ref' => 'Opening Balance',
            ]);
        }

        foreach ($orders as $order) {
            $amount = Money::toPaisa($order->total_amount);
            if ($amount > 0) {
                $debits->push([
                    'date' => Carbon::parse($order->order_date ?: $order->created_at)->startOfDay(),
                    'amount_paisa' => $amount,
                    'ref' => $order->order_number,
                ]);
            }
        }

        $creditPool = $paidPaisa + max(-$openingPaisa, 0);
        $buckets = [
            'current' => 0,
            'days_31_60' => 0,
            'days_61_90' => 0,
            'over_90' => 0,
        ];

        foreach ($debits->sortBy('date')->values() as $debit) {
            $remaining = $debit['amount_paisa'];
            if ($creditPool > 0) {
                $applied = min($creditPool, $remaining);
                $remaining -= $applied;
                $creditPool -= $applied;
            }

            if ($remaining <= 0) {
                continue;
            }

            $age = $debit['date']->diffInDays($asOf, false);
            if ($age <= 30) {
                $buckets['current'] += $remaining;
            } elseif ($age <= 60) {
                $buckets['days_31_60'] += $remaining;
            } elseif ($age <= 90) {
                $buckets['days_61_90'] += $remaining;
            } else {
                $buckets['over_90'] += $remaining;
            }
        }

        return [
            'customer' => $customer,
            'opening_paisa' => $openingPaisa,
            'opening' => Money::fromPaisa($openingPaisa),
            'billed_paisa' => $billedPaisa,
            'billed' => Money::fromPaisa($billedPaisa),
            'paid_paisa' => $paidPaisa,
            'paid' => Money::fromPaisa($paidPaisa),
            'balance_paisa' => $balancePaisa,
            'balance' => Money::fromPaisa($balancePaisa),
            'outstanding_paisa' => max($balancePaisa, 0),
            'outstanding' => Money::fromPaisa(max($balancePaisa, 0)),
            'advance_paisa' => max(-$balancePaisa, 0),
            'advance' => Money::fromPaisa(max(-$balancePaisa, 0)),
            'orders_count' => $orders->count(),
            'payments_count' => $payments->count(),
            'aging_paisa' => $buckets,
            'aging' => collect($buckets)->map(fn ($value) => Money::fromPaisa($value))->all(),
        ];
    }

    /**
     * @return Collection<int,array<string,mixed>>
     */
    public function rows(?int $tenantId = null, ?int $branchId = null, ?string $search = null, bool $balanceOnly = false): Collection
    {
        $customers = Customer::withoutGlobalScopes()
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->when($branchId, fn ($q) => $q->where(function ($query) use ($branchId) {
                $query->where('branch_id', $branchId)
                    ->orWhereHas('orders', fn ($orders) => $orders->withoutGlobalScopes()->where('branch_id', $branchId))
                    ->orWhereHas('payments', fn ($payments) => $payments->withoutGlobalScopes()->where('branch_id', $branchId));
            }))
            ->when($search, function ($q) use ($search) {
                $term = '%' . trim($search) . '%';
                $q->where(function ($query) use ($term) {
                    $query->where('name', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhere('whatsapp_number', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->orderBy('name')
            ->get();

        $rows = $this->rowsForCustomers($customers, $branchId);

        if ($balanceOnly) {
            $rows = $rows->filter(fn ($row) => $row['balance_paisa'] !== 0);
        }

        return $rows->sortByDesc('outstanding_paisa')->values();
    }

    /**
     * Batch ledger rows for many customers in two queries total
     * (orders + payments grouped in PHP) instead of two per customer.
     *
     * @param  Collection<int,Customer>  $customers
     * @return Collection<int,array<string,mixed>>
     */
    public function rowsForCustomers(Collection $customers, ?int $branchId = null, ?Carbon $asOf = null): Collection
    {
        $asOf = ($asOf ?: now())->copy()->startOfDay();

        if ($customers->isEmpty()) {
            return collect();
        }

        $customerIds = $customers->pluck('id')->all();
        $tenantIds = $customers->pluck('tenant_id')->unique()->all();

        $ordersByCustomer = Order::withoutGlobalScopes()
            ->whereIn('tenant_id', $tenantIds)
            ->whereIn('customer_id', $customerIds)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('order_date')
            ->orderBy('id')
            ->get()
            ->groupBy('customer_id');

        $paymentsByCustomer = Payment::withoutGlobalScopes()
            ->whereIn('tenant_id', $tenantIds)
            ->whereIn('customer_id', $customerIds)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get()
            ->groupBy('customer_id');

        return $customers->map(fn (Customer $customer) => $this->computeRow(
            $customer,
            $ordersByCustomer->get($customer->id, collect()),
            $paymentsByCustomer->get($customer->id, collect()),
            $branchId,
            $asOf
        ));
    }

    /**
     * @return array<string,mixed>
     */
    public function totals(?int $tenantId = null, ?int $branchId = null): array
    {
        $rows = $this->rows($tenantId, $branchId);
        $buckets = [
            'current' => 0,
            'days_31_60' => 0,
            'days_61_90' => 0,
            'over_90' => 0,
        ];

        foreach ($rows as $row) {
            foreach ($buckets as $key => $value) {
                $buckets[$key] += $row['aging_paisa'][$key];
            }
        }

        $outstanding = $rows->sum('outstanding_paisa');
        $advance = $rows->sum('advance_paisa');

        return [
            'customers' => $rows->count(),
            'customers_with_balance' => $rows->where('outstanding_paisa', '>', 0)->count(),
            'opening_paisa' => $rows->sum('opening_paisa'),
            'billed_paisa' => $rows->sum('billed_paisa'),
            'paid_paisa' => $rows->sum('paid_paisa'),
            'outstanding_paisa' => $outstanding,
            'outstanding' => Money::fromPaisa($outstanding),
            'advance_paisa' => $advance,
            'advance' => Money::fromPaisa($advance),
            'aging_paisa' => $buckets,
            'aging' => collect($buckets)->map(fn ($value) => Money::fromPaisa($value))->all(),
        ];
    }
}
