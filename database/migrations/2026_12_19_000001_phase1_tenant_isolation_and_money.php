<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tables that belong to a tenant (via tenant_id) and a branch. */
    private array $tenantTables = [
        'customers', 'designs', 'measurements', 'orders', 'order_items', 'payments',
        'inventory_items', 'suppliers', 'stock_transactions', 'expenses', 'cash_closings',
        'staff_attendances', 'staff_payouts', 'online_bookings', 'notification_logs',
        'activity_logs', 'shop_settings', 'order_status_logs',
    ];

    public function up(): void
    {
        // 1) tenant_id on every tenant-owned table.
        foreach ($this->tenantTables as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'tenant_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->nullOnDelete();
                });
            }
        }

        // 2) Stripe idempotency + guest snapshot columns.
        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'stripe_session_id')) {
            Schema::table('orders', function (Blueprint $t) {
                $t->string('stripe_session_id')->nullable()->index();
                $t->string('guest_name')->nullable();
                $t->string('guest_email')->nullable();
                $t->string('guest_phone', 50)->nullable();
            });
        }

        // 3) Backfill tenant_id from the branch's tenant (correlated subquery:
        //    portable across SQLite and MySQL UPDATE syntax).
        foreach ($this->tenantTables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'branch_id')) {
                DB::table($table)
                    ->whereNull('tenant_id')
                    ->whereNotNull('branch_id')
                    ->update(['tenant_id' => DB::raw("(SELECT tenant_id FROM branches WHERE branches.id = {$table}.branch_id)")]);
            }
        }
        // order_items / status logs inherit from their order.
        foreach (['order_items', 'order_status_logs'] as $child) {
            if (Schema::hasTable($child)) {
                DB::table($child)
                    ->whereNull('tenant_id')
                    ->update(['tenant_id' => DB::raw("(SELECT tenant_id FROM orders WHERE orders.id = {$child}.order_id)")]);
            }
        }

        // 4) Legacy rows with no branch: attach to the default tenant's main branch
        //    so tenant scoping never hides existing shop data.
        $defaultTenantId = DB::table('tenants')->orderBy('id')->value('id');
        if (!$defaultTenantId && DB::table('branches')->exists()) {
            $defaultTenantId = DB::table('tenants')->insertGetId([
                'name' => 'Bespoke Tailor', 'slug' => 'bespoke-tailor', 'status' => 'active',
                'shop_mode' => 'multiple', 'subscription_type' => 'lifetime',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('branches')->whereNull('tenant_id')->update(['tenant_id' => $defaultTenantId]);
        }
        if ($defaultTenantId) {
            $mainBranchId = DB::table('branches')->where('tenant_id', $defaultTenantId)
                ->orderByDesc('is_main')->orderBy('id')->value('id');
            foreach ($this->tenantTables as $table) {
                if (!Schema::hasTable($table)) {
                    continue;
                }
                DB::table($table)->whereNull('tenant_id')->update(['tenant_id' => $defaultTenantId]);
                if ($mainBranchId && Schema::hasColumn($table, 'branch_id')) {
                    DB::table($table)->whereNull('branch_id')->update(['branch_id' => $mainBranchId]);
                }
            }
            // Payments inherit branch/tenant from their order where still missing.
            DB::table('payments')->update([
                'branch_id' => DB::raw('(SELECT branch_id FROM orders WHERE orders.id = payments.order_id)'),
                'tenant_id' => DB::raw('(SELECT tenant_id FROM orders WHERE orders.id = payments.order_id)'),
            ]);
        }

        // 5) Money integrity backfill: order advances that never created a Payment
        //    row get one now, then every order's paid/remaining is re-derived
        //    from its payments (remaining never negative).
        if (Schema::hasTable('orders') && Schema::hasTable('payments')) {
            $orders = DB::table('orders')->get(['id', 'customer_id', 'branch_id', 'tenant_id', 'total_amount', 'paid_amount', 'order_date', 'created_by']);
            foreach ($orders as $order) {
                $paidSum = (float) DB::table('payments')->where('order_id', $order->id)->sum('amount');
                $recorded = (float) $order->paid_amount;
                if ($recorded > $paidSum + 0.005) {
                    DB::table('payments')->insert([
                        'branch_id' => $order->branch_id,
                        'tenant_id' => $order->tenant_id,
                        'order_id' => $order->id,
                        'customer_id' => $order->customer_id,
                        'amount' => round($recorded - $paidSum, 2),
                        'payment_date' => $order->order_date ?? now()->toDateString(),
                        'payment_method' => 'cash',
                        'payment_type' => 'advance',
                        'notes' => 'Advance recorded at order creation (migrated)',
                        'created_by' => $order->created_by,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $paidSum = $recorded;
                }
                DB::table('orders')->where('id', $order->id)->update([
                    'paid_amount' => round($paidSum, 2),
                    'remaining_amount' => round(max((float) $order->total_amount - $paidSum, 0), 2),
                ]);
            }
        }

        // 6) Unique Stripe transaction ids (idempotency backstop). Dedupe first.
        if (Schema::hasTable('payments')) {
            $dupes = DB::table('payments')->select('transaction_id')
                ->whereNotNull('transaction_id')->groupBy('transaction_id')
                ->havingRaw('COUNT(*) > 1')->pluck('transaction_id');
            foreach ($dupes as $txn) {
                $ids = DB::table('payments')->where('transaction_id', $txn)->orderBy('id')->pluck('id');
                foreach ($ids->slice(1) as $id) {
                    DB::table('payments')->where('id', $id)->update(['transaction_id' => $txn . '-dup-' . $id]);
                }
            }
            Schema::table('payments', function (Blueprint $t) {
                $t->unique('transaction_id', 'payments_transaction_id_unique');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $t) {
                $t->dropUnique('payments_transaction_id_unique');
            });
        }
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $t) {
                $t->dropColumn(['stripe_session_id', 'guest_name', 'guest_email', 'guest_phone']);
            });
        }
        foreach ($this->tenantTables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'tenant_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropConstrainedForeignId('tenant_id');
                });
            }
        }
    }
};
