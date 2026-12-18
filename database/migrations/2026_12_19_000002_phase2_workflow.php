<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------- SaaS plans ----------
        if (!Schema::hasTable('plans')) {
            Schema::create('plans', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->decimal('price', 10, 2)->default(0);
                $table->unsignedInteger('branch_limit')->nullable(); // null = unlimited
                $table->unsignedInteger('user_limit')->nullable();
                $table->unsignedInteger('monthly_order_limit')->nullable();
                $table->json('features')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasColumn('tenants', 'plan_id')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
            });
        }

        // Seed sensible plans (idempotent) and put existing tenants on Pro
        // so nothing that works today breaks when enforcement switches on.
        $allFeatures = [
            'customers' => true, 'designs' => true, 'measurements' => true,
            'orders' => true, 'tracking' => true, 'payments' => true,
            'invoices' => true, 'inventory' => true, 'staff' => true,
            'expenses' => true, 'bookings' => true, 'reports' => true,
            'reports_advanced' => true, 'ecommerce' => true,
        ];

        $plans = [
            [
                'name' => 'Starter', 'slug' => 'starter', 'price' => 0,
                'branch_limit' => 1, 'user_limit' => 3, 'monthly_order_limit' => 100,
                'features' => array_merge($allFeatures, [
                    'inventory' => false, 'staff' => false, 'expenses' => false,
                    'bookings' => false, 'reports_advanced' => false, 'ecommerce' => false,
                ]),
            ],
            [
                'name' => 'Growth', 'slug' => 'growth', 'price' => 2500,
                'branch_limit' => 3, 'user_limit' => 10, 'monthly_order_limit' => 500,
                'features' => array_merge($allFeatures, ['reports_advanced' => false]),
            ],
            [
                'name' => 'Pro', 'slug' => 'pro', 'price' => 5000,
                'branch_limit' => null, 'user_limit' => null, 'monthly_order_limit' => null,
                'features' => $allFeatures,
            ],
        ];

        foreach ($plans as $plan) {
            DB::table('plans')->updateOrInsert(
                ['slug' => $plan['slug']],
                array_merge($plan, [
                    'features' => json_encode($plan['features']),
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }

        $proId = DB::table('plans')->where('slug', 'pro')->value('id');
        if ($proId) {
            DB::table('tenants')->whereNull('plan_id')->update(['plan_id' => $proId]);
        }

        // ---------- Inventory consumption on order items ----------
        if (!Schema::hasColumn('order_items', 'inventory_item_id')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->foreignId('inventory_item_id')->nullable()->constrained('inventory_items')->nullOnDelete();
                $table->decimal('fabric_quantity', 10, 2)->nullable(); // per suit unit
            });
        }

        if (!Schema::hasColumn('orders', 'stock_consumed_at')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->timestamp('stock_consumed_at')->nullable();
            });
        }

        if (!Schema::hasColumn('stock_transactions', 'order_id')) {
            Schema::table('stock_transactions', function (Blueprint $table) {
                $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
                $table->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            });
        }

        // ---------- Honest notification tracking ----------
        if (!Schema::hasColumn('notification_logs', 'action_url')) {
            Schema::table('notification_logs', function (Blueprint $table) {
                $table->string('action_url', 1000)->nullable();
                $table->string('error', 500)->nullable();
                $table->timestamp('sent_at')->nullable();
            });
        }

        // Historical rows were marked "sent" without anything being sent.
        // Correct the record: they were never dispatched.
        DB::table('notification_logs')
            ->where('status', 'sent')
            ->whereNull('sent_at')
            ->update(['status' => 'skipped-no-config', 'error' => 'Historical log: no message was actually dispatched.']);

        // ---------- Booking status flow (rejected -> cancelled) ----------
        DB::table('online_bookings')->where('status', 'rejected')->update(['status' => 'cancelled']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('notification_logs', 'action_url')) {
            Schema::table('notification_logs', function (Blueprint $table) {
                $table->dropColumn(['action_url', 'error', 'sent_at']);
            });
        }
        if (Schema::hasColumn('stock_transactions', 'order_id')) {
            Schema::table('stock_transactions', function (Blueprint $table) {
                $table->dropConstrainedForeignId('order_id');
                $table->dropConstrainedForeignId('order_item_id');
            });
        }
        if (Schema::hasColumn('orders', 'stock_consumed_at')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('stock_consumed_at');
            });
        }
        if (Schema::hasColumn('order_items', 'inventory_item_id')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->dropConstrainedForeignId('inventory_item_id');
                $table->dropColumn('fabric_quantity');
            });
        }
        if (Schema::hasColumn('tenants', 'plan_id')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->dropConstrainedForeignId('plan_id');
            });
        }
        Schema::dropIfExists('plans');
    }
};
