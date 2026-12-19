<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Always: default tenant + branch + Admin + Master Admin (env passwords).
        $this->call(AdminUserSeeder::class);

        // Demo content is opt-in so production installs start clean, and
        // it never seeds in production even if the env flag is set.
        if (!app()->environment('production') && filter_var(env('SEED_DEMO_DATA', false), FILTER_VALIDATE_BOOLEAN)) {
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
