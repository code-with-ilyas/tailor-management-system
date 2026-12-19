<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\StaffPayout;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Collection;

class CommissionService
{
    /**
     * Create pending commission payouts for assigned tailor/cutting staff
     * when an order is delivered. Idempotent per order + staff member.
     *
     * @return Collection<int,StaffPayout>
     */
    public function applyForDeliveredOrder(Order $order): Collection
    {
        if ($order->status !== Order::STATUS_DELIVERED) {
            return collect();
        }

        $order->loadMissing('items');
        $suits = max((int) $order->items->sum('quantity'), 1);
        $basePaisa = Money::toPaisa($order->total_amount);
        $created = collect();

        $staffIds = collect([$order->tailor_id, $order->cutting_master_id])
            ->filter()
            ->unique()
            ->values();

        foreach ($staffIds as $staffId) {
            $staff = User::withoutGlobalScopes()->find($staffId);
            if (!$staff || (int) $staff->tenant_id !== (int) $order->tenant_id) {
                continue;
            }

            $rate = (float) ($staff->commission_rate ?? 0);
            if ($rate <= 0) {
                continue;
            }

            $amountPaisa = (int) round($basePaisa * min($rate, 100) / 100);
            if ($amountPaisa <= 0) {
                continue;
            }

            $payout = StaffPayout::withoutGlobalScopes()->firstOrCreate(
                [
                    'order_id' => $order->id,
                    'user_id' => $staff->id,
                    'payout_type' => 'commission',
                ],
                [
                    'tenant_id' => $order->tenant_id,
                    'branch_id' => $order->branch_id,
                    'status' => StaffPayout::STATUS_PENDING,
                    'suits_completed' => $suits,
                    'amount' => Money::fromPaisa($amountPaisa),
                    'commission_rate' => $rate,
                    'commission_base' => Money::fromPaisa($basePaisa),
                    'payout_date' => $order->delivered_date ?: now()->toDateString(),
                    'notes' => "Auto commission for delivered order {$order->order_number} at " . Money::percent($rate) . '.',
                    'created_by' => auth()->id(),
                ]
            );

            if ($payout->wasRecentlyCreated) {
                $created->push($payout);
                ActivityLog::record('create', 'staff', "Pending commission " . Money::format($payout->amount) . " created for {$staff->name} on {$order->order_number}.");
            }
        }

        return $created;
    }
}
