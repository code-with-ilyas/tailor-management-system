<?php

namespace Database\Seeders;

use App\Models\Order;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        // Demo data must never seed in production.
        if (app()->environment('production')) {
            return;
        }

        $orders = [
            [
                'order_number' => 'ORD-00001',
                'customer_id' => 1,
                'measurement_id' => 1,
                'order_date' => '2024-03-15',
                'delivery_date' => '2024-03-25',
                'status' => 'delivered',
                'subtotal' => 450,
                'discount' => 0,
                'tax' => 0,
                'total_amount' => 450,
                'paid_amount' => 450,
                'remaining_amount' => 0,
                'notes' => 'Wedding order',
                'delivery_address' => 'Bur Dubai, Dubai',
                'payment_method' => 'cash',
                'created_by' => 2,
            ],
            [
                'order_number' => 'ORD-00002',
                'customer_id' => 2,
                'measurement_id' => 2,
                'order_date' => '2024-03-18',
                'delivery_date' => '2024-03-30',
                'status' => 'stitching',
                'subtotal' => 400,
                'discount' => 20,
                'tax' => 0,
                'total_amount' => 380,
                'paid_amount' => 200,
                'remaining_amount' => 180,
                'notes' => 'Eid order',
                'delivery_address' => 'Deira, Dubai',
                'payment_method' => 'card',
                'created_by' => 2,
            ],
            [
                'order_number' => 'ORD-00003',
                'customer_id' => 3,
                'measurement_id' => null,
                'order_date' => '2024-03-20',
                'delivery_date' => '2024-04-05',
                'status' => 'cutting',
                'subtotal' => 250,
                'discount' => 0,
                'tax' => 0,
                'total_amount' => 250,
                'paid_amount' => 250,
                'remaining_amount' => 0,
                'notes' => 'Rush order',
                'delivery_address' => 'Jumeirah, Dubai',
                'payment_method' => 'online',
                'created_by' => 1,
            ],
        ];

        foreach ($orders as $order) {
            Order::create($order);
        }
    }
}