<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('tracking_code', 20)->nullable()->unique()->after('order_number');
        });

        // Backfill: every existing order gets an unguessable tracking code so
        // public tracking can work with the code alone (no phone number).
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // no 0/O/1/I/L confusion
        $used = [];
        DB::table('orders')->orderBy('id')->chunkById(200, function ($orders) use ($alphabet, &$used) {
            foreach ($orders as $order) {
                do {
                    $code = 'TRK-';
                    for ($i = 0; $i < 8; $i++) {
                        $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
                    }
                } while (isset($used[$code]));
                $used[$code] = true;

                DB::table('orders')->where('id', $order->id)->update(['tracking_code' => $code]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['tracking_code']);
            $table->dropColumn('tracking_code');
        });
    }
};
