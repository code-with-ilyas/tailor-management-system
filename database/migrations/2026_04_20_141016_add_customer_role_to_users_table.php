<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Role is stored as a plain string (validated in the application layer),
     * so no Doctrine DBAL column change is required. On MySQL this converts
     * any legacy ENUM column to VARCHAR; on SQLite the base migration already
     * creates a string column, so this is a no-op.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role VARCHAR(32) NOT NULL DEFAULT 'customer'");
        }
    }

    public function down(): void
    {
        // Role stays a string; nothing to revert.
    }
};
