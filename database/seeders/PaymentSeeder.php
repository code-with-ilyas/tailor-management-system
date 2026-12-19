<?php

namespace Database\Seeders;

use App\Models\Payment;
use Illuminate\Database\Seeder;

class PaymentSeeder extends Seeder
{
    public function run(): void
    {
        // Demo data must never seed in production.
        if (app()->environment('production')) {
            return;
        }

        Payment::create([
            'order_id' => 1,
            'customer_id' => 1,
            'amount' => 450,
            'payment_date' => '2024-03-15',
            'payment_method' => 'cash',
            'transaction_id' => null,
            'notes' => 'Full payment at order time',
            'created_by' => 2,
        ]);

        Payment::create([
            'order_id' => 2,
            'customer_id' => 2,
            'amount' => 200,
            'payment_date' => '2024-03-18',
            'payment_method' => 'card',
            'transaction_id' => 'TXN123456',
            'notes' => 'Advance payment',
            'created_by' => 2,
        ]);

        Payment::create([
            'order_id' => 3,
            'customer_id' => 3,
            'amount' => 250,
            'payment_date' => '2024-03-20',
            'payment_method' => 'online',
            'transaction_id' => 'ONLINE789012',
            'notes' => 'Full online payment',
            'created_by' => 1,
        ]);
    }
}