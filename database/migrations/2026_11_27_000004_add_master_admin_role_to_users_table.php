<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', [
                'master_admin',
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
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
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
    }
};
