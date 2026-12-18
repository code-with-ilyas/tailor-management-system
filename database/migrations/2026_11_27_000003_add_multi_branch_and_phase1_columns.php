<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Users: branch_id, expanded roles, staff profile fields
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('id')->constrained('branches')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'specialty')) {
                $table->string('specialty')->nullable()->after('role');
            }
            if (!Schema::hasColumn('users', 'salary')) {
                $table->decimal('salary', 10, 2)->default(0)->after('specialty');
            }
            if (!Schema::hasColumn('users', 'commission_rate')) {
                $table->decimal('commission_rate', 10, 2)->default(0)->after('salary');
            }
            $table->enum('role', [
                'admin',
                'manager',
                'receptionist',
                'cutting_master',
                'tailor',
                'accountant',
                'cashier',
                'customer',
            ])->default('customer')->change();
        });

        // 2. Customers: branch_id, whatsapp_number, notes, opening_balance + indexes
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('id')->constrained('branches')->nullOnDelete();
            }
            if (!Schema::hasColumn('customers', 'whatsapp_number')) {
                $table->string('whatsapp_number', 50)->nullable()->after('phone');
            }
            if (!Schema::hasColumn('customers', 'notes')) {
                $table->text('notes')->nullable()->after('city');
            }
            if (!Schema::hasColumn('customers', 'opening_balance')) {
                $table->decimal('opening_balance', 10, 2)->default(0)->after('notes');
            }

            $table->index('name', 'customers_name_idx');
            $table->index('phone', 'customers_phone_idx');
            $table->index('whatsapp_number', 'customers_whatsapp_idx');
        });

        // 3. Designs: branch_id
        Schema::table('designs', function (Blueprint $table) {
            if (!Schema::hasColumn('designs', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('id')->constrained('branches')->nullOnDelete();
            }
            $table->index(['is_active', 'category', 'gender'], 'designs_filter_idx');
        });

        // 4. Measurements: branch_id + additional garment fields
        Schema::table('measurements', function (Blueprint $table) {
            if (!Schema::hasColumn('measurements', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('id')->constrained('branches')->nullOnDelete();
            }
            if (!Schema::hasColumn('measurements', 'collar')) {
                $table->decimal('collar', 5, 1)->nullable()->after('neck');
            }
            if (!Schema::hasColumn('measurements', 'shalwar_length')) {
                $table->decimal('shalwar_length', 5, 1)->nullable()->after('outseam');
            }
            if (!Schema::hasColumn('measurements', 'bottom')) {
                $table->decimal('bottom', 5, 1)->nullable()->after('shalwar_length');
            }
            if (!Schema::hasColumn('measurements', 'pant_length')) {
                $table->decimal('pant_length', 5, 1)->nullable()->after('bottom');
            }
            if (!Schema::hasColumn('measurements', 'fabric_preference')) {
                $table->string('fabric_preference')->nullable()->after('notes');
            }
        });

        // 5. Orders: branch_id, staff assignments, workflow dates, charges, visual style options + indexes
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('id')->constrained('branches')->nullOnDelete();
            }
            if (!Schema::hasColumn('orders', 'cutting_master_id')) {
                $table->foreignId('cutting_master_id')->nullable()->after('measurement_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('orders', 'tailor_id')) {
                $table->foreignId('tailor_id')->nullable()->after('cutting_master_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('orders', 'cutting_date')) {
                $table->date('cutting_date')->nullable()->after('delivery_date');
            }
            if (!Schema::hasColumn('orders', 'tailor_assigned_date')) {
                $table->date('tailor_assigned_date')->nullable()->after('cutting_date');
            }
            if (!Schema::hasColumn('orders', 'expected_return_date')) {
                $table->date('expected_return_date')->nullable()->after('tailor_assigned_date');
            }
            if (!Schema::hasColumn('orders', 'ready_date')) {
                $table->date('ready_date')->nullable()->after('expected_return_date');
            }
            if (!Schema::hasColumn('orders', 'delivered_date')) {
                $table->date('delivered_date')->nullable()->after('ready_date');
            }
            if (!Schema::hasColumn('orders', 'delay_reason')) {
                $table->string('delay_reason')->nullable()->after('status');
            }
            if (!Schema::hasColumn('orders', 'urgent_charges')) {
                $table->decimal('urgent_charges', 10, 2)->default(0)->after('tax');
            }
            if (!Schema::hasColumn('orders', 'extra_charges')) {
                $table->decimal('extra_charges', 10, 2)->default(0)->after('urgent_charges');
            }
            if (!Schema::hasColumn('orders', 'is_urgent')) {
                $table->boolean('is_urgent')->default(false)->after('extra_charges');
            }
            if (!Schema::hasColumn('orders', 'style_options')) {
                $table->json('style_options')->nullable()->after('notes');
            }

            $table->index('status', 'orders_status_idx');
            $table->index('order_date', 'orders_order_date_idx');
            $table->index('delivery_date', 'orders_delivery_date_idx');
        });

        // 6. Payments: branch_id, payment_type, reference_no + index
        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('id')->constrained('branches')->nullOnDelete();
            }
            if (!Schema::hasColumn('payments', 'payment_type')) {
                $table->string('payment_type', 30)->default('payment')->after('payment_method');
            }
            if (!Schema::hasColumn('payments', 'reference_no')) {
                $table->string('reference_no', 100)->nullable()->after('transaction_id');
            }
            $table->index('payment_date', 'payments_date_idx');
        });
    }

    public function down(): void
    {
        // Non-destructive down for safety in existing environments
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('payments_date_idx');
            $table->dropConstrainedForeignId('branch_id');
            $table->dropColumn(['payment_type', 'reference_no']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_status_idx');
            $table->dropIndex('orders_order_date_idx');
            $table->dropIndex('orders_delivery_date_idx');
            $table->dropConstrainedForeignId('branch_id');
            $table->dropConstrainedForeignId('cutting_master_id');
            $table->dropConstrainedForeignId('tailor_id');
            $table->dropColumn([
                'cutting_date', 'tailor_assigned_date', 'expected_return_date',
                'ready_date', 'delivered_date', 'delay_reason',
                'urgent_charges', 'extra_charges', 'is_urgent', 'style_options',
            ]);
        });

        Schema::table('measurements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
            $table->dropColumn(['collar', 'shalwar_length', 'bottom', 'pant_length', 'fabric_preference']);
        });

        Schema::table('designs', function (Blueprint $table) {
            $table->dropIndex('designs_filter_idx');
            $table->dropConstrainedForeignId('branch_id');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('customers_name_idx');
            $table->dropIndex('customers_phone_idx');
            $table->dropIndex('customers_whatsapp_idx');
            $table->dropConstrainedForeignId('branch_id');
            $table->dropColumn(['whatsapp_number', 'notes', 'opening_balance']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
            $table->dropColumn(['specialty', 'salary', 'commission_rate']);
        });
    }
};
