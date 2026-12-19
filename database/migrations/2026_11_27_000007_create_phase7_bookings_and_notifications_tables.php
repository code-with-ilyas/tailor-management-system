<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('online_bookings')) {
            Schema::create('online_bookings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->string('booking_code', 30)->unique();
                $table->string('customer_name');
                $table->string('phone', 50);
                $table->string('whatsapp_number', 50)->nullable();
                $table->string('suit_type', 100);
                $table->string('fabric_choice')->nullable();
                $table->json('measurements')->nullable();
                $table->date('preferred_delivery_date')->nullable();
                $table->text('notes')->nullable();
                $table->string('status', 30)->default('pending');
                $table->foreignId('converted_order_id')->nullable()->constrained('orders')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'phone']);
            });
        }

        if (!Schema::hasTable('notification_logs')) {
            Schema::create('notification_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
                $table->foreignId('booking_id')->nullable()->constrained('online_bookings')->nullOnDelete();
                $table->string('channel', 20)->default('whatsapp');
                $table->string('recipient', 50);
                $table->string('event_type', 50);
                $table->text('message');
                $table->string('status', 20)->default('sent');
                $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['order_id', 'event_type', 'channel'], 'notif_dup_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
        Schema::dropIfExists('online_bookings');
    }
};
