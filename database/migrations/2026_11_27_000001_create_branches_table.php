<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('branches')) {
            Schema::create('branches', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('code', 20)->unique();
                $table->string('tagline')->nullable();
                $table->text('description')->nullable();
                $table->string('logo')->nullable();
                $table->string('hero_image')->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('whatsapp', 50)->nullable();
                $table->string('email')->nullable();
                $table->text('address')->nullable();
                $table->string('city', 100)->nullable();
                $table->string('country', 100)->nullable();
                $table->string('currency', 10)->default('PKR');
                $table->string('currency_symbol', 10)->default('Rs.');
                $table->string('opening_hours')->nullable();
                $table->string('map_url')->nullable();
                $table->boolean('is_main')->default(false);
                $table->boolean('is_active')->default(true);
                $table->integer('display_order')->default(0);
                $table->timestamps();

                $table->index(['is_active', 'display_order']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
