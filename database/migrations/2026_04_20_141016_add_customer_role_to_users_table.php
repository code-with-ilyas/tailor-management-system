<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Modify enum to include 'customer'
            $table->enum('role', ['admin', 'manager', 'tailor', 'cashier', 'customer'])
                  ->default('customer')
                  ->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'manager', 'tailor', 'cashier'])
                  ->default('cashier')
                  ->change();
        });
    }
};