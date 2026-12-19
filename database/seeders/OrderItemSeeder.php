<?php

namespace Database\Seeders;

use App\Models\OrderItem;
use Illuminate\Database\Seeder;

class OrderItemSeeder extends Seeder
{
    public function run(): void
    {
        // Demo data must never seed in production.
        if (app()->environment('production')) {
            return;
        }

        // Order 1 items
        OrderItem::create([
            'order_id' => 1,
            'design_id' => 1,
            'design_name' => 'Classic Formal Shirt',
            'category' => 'shirt',
            'quantity' => 2,
            'unit_price' => 150,
            'total' => 300,
            'customization_notes' => 'Blue color, button down collar',
        ]);
        
        OrderItem::create([
            'order_id' => 1,
            'design_id' => 5,
            'design_name' => 'Classic Trousers',
            'category' => 'pant',
            'quantity' => 1,
            'unit_price' => 150,
            'total' => 150,
            'customization_notes' => 'Black color, slim fit',
        ]);

        // Order 2 items
        OrderItem::create([
            'order_id' => 2,
            'design_id' => 8,
            'design_name' => 'Simple Kameez',
            'category' => 'kameez',
            'quantity' => 2,
            'unit_price' => 200,
            'total' => 400,
            'customization_notes' => 'Pastel colors, light embroidery',
        ]);

        // Order 3 items
        OrderItem::create([
            'order_id' => 3,
            'design_id' => 3,
            'design_name' => 'Simple Kurta',
            'category' => 'kurta',
            'quantity' => 1,
            'unit_price' => 250,
            'total' => 250,
            'customization_notes' => 'White color, straight cut',
        ]);
    }
}