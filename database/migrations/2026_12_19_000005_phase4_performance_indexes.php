<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4 performance indexes for the hot list/report filters.
 * Guarded per-driver so re-running on MySQL or SQLite never errors
 * when an index already exists.
 */
return new class extends Migration
{
    /** @var array<string, array<int, array{0: string, 1: array<int,string>}>> */
    private array $indexes = [
        'orders' => [
            ['orders_tenant_status_idx', ['tenant_id', 'status']],
            ['orders_tenant_delivery_idx', ['tenant_id', 'delivery_date']],
            ['orders_customer_status_idx', ['customer_id', 'status']],
            ['orders_tenant_orderdate_idx', ['tenant_id', 'order_date']],
        ],
        'payments' => [
            ['payments_tenant_date_idx', ['tenant_id', 'payment_date']],
            ['payments_order_idx', ['order_id']],
            ['payments_customer_idx', ['customer_id']],
        ],
        'order_items' => [
            ['order_items_order_idx', ['order_id']],
        ],
        'measurements' => [
            ['measurements_tenant_customer_idx', ['tenant_id', 'customer_id']],
        ],
        'customers' => [
            ['customers_tenant_phone_idx', ['tenant_id', 'phone']],
        ],
        'activity_logs' => [
            ['activity_tenant_created_idx', ['tenant_id', 'created_at']],
        ],
        'notification_logs' => [
            ['notif_tenant_status_idx', ['tenant_id', 'status']],
        ],
        'inventory_items' => [
            ['inventory_tenant_branch_idx', ['tenant_id', 'branch_id']],
        ],
        'stock_transactions' => [
            ['stock_tx_item_idx', ['inventory_item_id']],
            ['stock_tx_supplier_idx', ['supplier_id']],
        ],
        'online_bookings' => [
            ['bookings_tenant_status_idx', ['tenant_id', 'status']],
        ],
        'staff_payouts' => [
            ['payouts_user_status_idx', ['user_id', 'status']],
        ],
        'expenses' => [
            ['expenses_tenant_date_idx', ['tenant_id', 'expense_date']],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $defs) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            foreach ($defs as [$name, $columns]) {
                $missing = collect($columns)->contains(fn ($col) => !Schema::hasColumn($table, $col));
                if ($missing || $this->indexExists($table, $name)) {
                    continue;
                }
                Schema::table($table, function (Blueprint $t) use ($columns, $name) {
                    $t->index($columns, $name);
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $defs) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            foreach ($defs as [$name]) {
                if ($this->indexExists($table, $name)) {
                    Schema::table($table, function (Blueprint $t) use ($name) {
                        $t->dropIndex($name);
                    });
                }
            }
        }
    }

    private function indexExists(string $table, string $name): bool
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            $rows = Schema::getConnection()->select(
                "SELECT name FROM sqlite_master WHERE type='index' AND tbl_name = ? AND name = ?",
                [$table, $name]
            );

            return !empty($rows);
        }

        $rows = Schema::getConnection()->select(
            'SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?',
            [$table, $name]
        );

        return !empty($rows);
    }
};
