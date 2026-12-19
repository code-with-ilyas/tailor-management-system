<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\StockTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Fabric/material consumption for orders.
 *
 * Stock leaves inventory when an order enters Cutting, and returns if the
 * order is cancelled afterwards. Consumption is idempotent via
 * orders.stock_consumed_at and every movement writes a StockTransaction
 * linked to the order, so the inventory ledger always explains itself.
 */
class StockService
{
    /**
     * Deduct fabric for every order line that references an inventory item.
     * Blocks (ValidationException) if any item lacks sufficient stock —
     * stock can never go negative.
     */
    public static function consumeForOrder(Order $order): void
    {
        if ($order->stock_consumed_at) {
            return; // already consumed — idempotent
        }

        $order->loadMissing('items.inventoryItem');
        $lines = $order->items->filter(fn ($item) => $item->stockRequired() > 0);
        if ($lines->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($order, $lines) {
            // Aggregate per inventory item (two lines may share one fabric).
            $required = [];
            foreach ($lines as $line) {
                $required[$line->inventory_item_id] = ($required[$line->inventory_item_id] ?? 0) + $line->stockRequired();
            }

            $locked = [];
            $shortages = [];
            foreach ($required as $itemId => $qty) {
                $item = InventoryItem::lockForUpdate()->find($itemId);
                if (!$item) {
                    $shortages[] = "Inventory item #{$itemId} is no longer available.";
                    continue;
                }
                $locked[$itemId] = $item;
                if ((float) $item->quantity < $qty) {
                    $shortages[] = "Insufficient stock for {$item->name}: need {$qty} {$item->unit}, only {$item->quantity} available.";
                }
            }

            if ($shortages) {
                throw ValidationException::withMessages(['stock' => $shortages]);
            }

            foreach ($lines as $line) {
                $item = $locked[$line->inventory_item_id];
                $qty = $line->stockRequired();
                $item->decrement('quantity', $qty);

                StockTransaction::create([
                    'tenant_id' => $order->tenant_id,
                    'branch_id' => $order->branch_id,
                    'inventory_item_id' => $item->id,
                    'order_id' => $order->id,
                    'order_item_id' => $line->id,
                    'type' => 'out',
                    'quantity' => $qty,
                    'unit_cost' => $item->cost_price,
                    'total_cost' => round($qty * (float) $item->cost_price, 2),
                    'transaction_date' => now()->toDateString(),
                    'notes' => "Fabric issued for order {$order->order_number} (cutting)",
                    'created_by' => auth()->id(),
                ]);
            }

            $order->forceFill(['stock_consumed_at' => now()])->saveQuietly();
        });
    }

    /** Return previously consumed fabric (order cancelled / items changed). */
    public static function releaseForOrder(Order $order, string $reason = 'Order cancelled — fabric returned'): void
    {
        if (!$order->stock_consumed_at) {
            return;
        }

        DB::transaction(function () use ($order, $reason) {
            $outs = StockTransaction::where('order_id', $order->id)
                ->where('type', 'out')
                ->lockForUpdate()
                ->get();

            foreach ($outs as $out) {
                $item = InventoryItem::lockForUpdate()->find($out->inventory_item_id);
                if (!$item) {
                    continue;
                }
                $item->increment('quantity', (float) $out->quantity);

                StockTransaction::create([
                    'tenant_id' => $order->tenant_id,
                    'branch_id' => $order->branch_id,
                    'inventory_item_id' => $item->id,
                    'order_id' => $order->id,
                    'order_item_id' => $out->order_item_id,
                    'type' => 'in',
                    'quantity' => $out->quantity,
                    'unit_cost' => $out->unit_cost,
                    'total_cost' => $out->total_cost,
                    'transaction_date' => now()->toDateString(),
                    'notes' => $reason . " ({$order->order_number})",
                    'created_by' => auth()->id(),
                ]);
            }

            $order->forceFill(['stock_consumed_at' => null])->saveQuietly();
        });
    }

    /** Re-sync consumption after order items change. */
    public static function resyncForOrder(Order $order): void
    {
        if (!$order->stock_consumed_at) {
            return;
        }
        self::releaseForOrder($order, 'Order items changed — fabric re-issued');
        $order->refresh();
        self::consumeForOrder($order);
    }
}
