<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('shop_settings')) {
            Schema::create('shop_settings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnDelete();
                $table->string('key', 120);
                $table->longText('value')->nullable();
                $table->string('group', 60)->default('general');
                $table->string('type', 30)->default('text'); // text, textarea, json, boolean, image
                $table->timestamps();

                $table->unique(['branch_id', 'key']);
                $table->index(['group', 'key']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_settings');
    }
};
