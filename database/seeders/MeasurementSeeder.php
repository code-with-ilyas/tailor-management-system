<?php

namespace Database\Seeders;

use App\Models\Measurement;
use Illuminate\Database\Seeder;

class MeasurementSeeder extends Seeder
{
    public function run(): void
    {
        // Demo data must never seed in production.
        if (app()->environment('production')) {
            return;
        }

        // Measurements for customer ID 1 (Ahmed Khan)
        Measurement::create([
            'customer_id' => 1,
            'name' => 'Ahmed Standard Measurements',
            'is_default' => true,
            'chest' => 42,
            'waist' => 34,
            'hip' => 40,
            'length' => 30,
            'shoulders' => 18,
            'sleeves' => 25,
            'armhole' => 10,
            'neck' => 16,
            'bicep' => 14,
            'wrist' => 8,
            'inseam' => 32,
            'outseam' => 40,
            'thigh' => 22,
            'knee' => 16,
            'notes' => 'Standard fit, prefers loose comfort',
        ]);

        // Measurements for customer ID 2 (Fatima Ali)
        Measurement::create([
            'customer_id' => 2,
            'name' => 'Fatima Kurta Measurements',
            'is_default' => true,
            'chest' => 38,
            'waist' => 30,
            'hip' => 40,
            'length' => 45,
            'shoulders' => 15,
            'sleeves' => 22,
            'armhole' => 9,
            'neck' => 14,
            'bicep' => 12,
            'wrist' => 7,
            'notes' => 'For kurtis and kameez, prefers fitted look',
        ]);
    }
}