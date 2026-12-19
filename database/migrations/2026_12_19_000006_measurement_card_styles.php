<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('measurements', function (Blueprint $table) {
            $table->string('collar_style')->nullable()->after('collar');
            $table->string('cuff_style')->nullable()->after('collar_style');
            $table->string('pocket_style')->nullable()->after('cuff_style');
            $table->string('daman_style')->nullable()->after('pocket_style');
            $table->string('placket_style')->nullable()->after('daman_style');
        });
    }

    public function down(): void
    {
        Schema::table('measurements', function (Blueprint $table) {
            $table->dropColumn(['collar_style', 'cuff_style', 'pocket_style', 'daman_style', 'placket_style']);
        });
    }
};
