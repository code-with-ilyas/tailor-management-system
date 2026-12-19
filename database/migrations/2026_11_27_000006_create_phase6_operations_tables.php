<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('staff_attendances')) {
            Schema::create('staff_attendances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->date('attendance_date');
                $table->time('check_in')->nullable();
                $table->time('check_out')->nullable();
                $table->string('status', 20)->default('present');
                $table->string('notes')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'attendance_date']);
            });
        }

        if (!Schema::hasTable('staff_payouts')) {
            Schema::create('staff_payouts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('payout_type', 30)->default('commission');
                $table->integer('suits_completed')->default(0);
                $table->decimal('amount', 10, 2);
                $table->date('payout_date');
                $table->string('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('suppliers')) {
            Schema::create('suppliers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->string('name');
                $table->string('phone', 50)->nullable();
                $table->string('email')->nullable();
                $table->text('address')->nullable();
                $table->decimal('balance', 10, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('inventory_items')) {
            Schema::create('inventory_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
                $table->string('name');
                $table->string('sku', 60)->nullable();
                $table->string('category', 50)->default('fabric');
                $table->string('unit', 30)->default('meters');
                $table->decimal('quantity', 10, 2)->default(0);
                $table->decimal('min_stock_alert', 10, 2)->default(5);
                $table->decimal('cost_price', 10, 2)->default(0);
                $table->decimal('sale_price', 10, 2)->default(0);
                $table->timestamps();

                $table->index(['category', 'quantity']);
            });
        }

        if (!Schema::hasTable('stock_transactions')) {
            Schema::create('stock_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
                $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
                $table->enum('type', ['in', 'out']);
                $table->decimal('quantity', 10, 2);
                $table->decimal('unit_cost', 10, 2)->default(0);
                $table->decimal('total_cost', 10, 2)->default(0);
                $table->date('transaction_date');
                $table->string('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->string('category', 60)->default('other');
                $table->string('title');
                $table->decimal('amount', 10, 2);
                $table->date('expense_date');
                $table->string('payment_method', 30)->default('cash');
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['expense_date', 'category']);
            });
        }

        if (!Schema::hasTable('cash_closings')) {
            Schema::create('cash_closings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->date('closing_date');
                $table->decimal('opening_cash', 10, 2)->default(0);
                $table->decimal('cash_received', 10, 2)->default(0);
                $table->decimal('cash_expenses', 10, 2)->default(0);
                $table->decimal('expected_closing', 10, 2)->default(0);
                $table->decimal('actual_cash', 10, 2)->default(0);
                $table->decimal('difference', 10, 2)->default(0);
                $table->string('notes')->nullable();
                $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_closings');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('stock_transactions');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('staff_payouts');
        Schema::dropIfExists('staff_attendances');
    }
};
