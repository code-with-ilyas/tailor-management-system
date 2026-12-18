<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->string('name')->nullable();
            $table->boolean('is_default')->default(false);
            $table->decimal('chest', 5, 1)->nullable();
            $table->decimal('waist', 5, 1)->nullable();
            $table->decimal('hip', 5, 1)->nullable();
            $table->decimal('length', 5, 1)->nullable();
            $table->decimal('shoulders', 5, 1)->nullable();
            $table->decimal('sleeves', 5, 1)->nullable();
            $table->decimal('armhole', 5, 1)->nullable();
            $table->decimal('neck', 5, 1)->nullable();
            $table->decimal('bicep', 5, 1)->nullable();
            $table->decimal('wrist', 5, 1)->nullable();
            $table->decimal('inseam', 5, 1)->nullable();
            $table->decimal('outseam', 5, 1)->nullable();
            $table->decimal('thigh', 5, 1)->nullable();
            $table->decimal('knee', 5, 1)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('measurements');
    }
};