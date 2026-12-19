<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Always: default tenant + branch + Admin + Master Admin (env passwords).
        $this->call(AdminUserSeeder::class);

        // Demo content is opt-in so production installs start clean.
        if (filter_var(env('SEED_DEMO_DATA', false), FILTER_VALIDATE_BOOLEAN)) {
            $this->call([
                UserSeeder::class,
                CustomerSeeder::class,
                DesignSeeder::class,
                MeasurementSeeder::class,
                OrderSeeder::class,
                OrderItemSeeder::class,
                PaymentSeeder::class,
            ]);

            // Keep demo order totals derived from their payments.
            \App\Models\Order::withoutGlobalScopes()->each(fn ($order) => $order->syncPaymentTotals());
        }
    }
}
