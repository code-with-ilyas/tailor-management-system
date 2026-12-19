<?php

namespace Database\Seeders;

use App\Models\Design;
use Illuminate\Database\Seeder;

class DesignSeeder extends Seeder
{
    public function run(): void
    {
        // Demo data must never seed in production.
        if (app()->environment('production')) {
            return;
        }

        $designs = [
            // Men's Designs
            [
                'name' => 'Classic Formal Shirt',
                'slug' => 'classic-formal-shirt',
                'description' => 'Classic fit formal shirt with French cuffs',
                'category' => 'shirt',
                'gender' => 'male',
                'price' => 150,
                'is_active' => true,
                'display_order' => 1,
            ],
            [
                'name' => 'Slim Fit Casual Shirt',
                'slug' => 'slim-fit-casual-shirt',
                'description' => 'Modern slim fit casual shirt',
                'category' => 'shirt',
                'gender' => 'male',
                'price' => 120,
                'is_active' => true,
                'display_order' => 2,
            ],
            [
                'name' => 'Simple Kurta',
                'slug' => 'simple-kurta',
                'description' => 'Traditional simple kurta for daily wear',
                'category' => 'kurta',
                'gender' => 'male',
                'price' => 250,
                'is_active' => true,
                'display_order' => 3,
            ],
            [
                'name' => 'Designer Kurta with Embroidery',
                'slug' => 'designer-kurta-embroidery',
                'description' => 'Premium kurta with detailed embroidery work',
                'category' => 'kurta',
                'gender' => 'male',
                'price' => 450,
                'is_active' => true,
                'display_order' => 4,
            ],
            [
                'name' => 'Classic Trousers',
                'slug' => 'classic-trousers',
                'description' => 'Classic fit formal trousers',
                'category' => 'pant',
                'gender' => 'male',
                'price' => 180,
                'is_active' => true,
                'display_order' => 5,
            ],
            [
                'name' => 'Premium Sherwani',
                'slug' => 'premium-sherwani',
                'description' => 'Luxury sherwani for weddings and special events',
                'category' => 'sherwani',
                'gender' => 'male',
                'price' => 1500,
                'is_active' => true,
                'display_order' => 6,
            ],
            [
                'name' => 'Wedding Waistcoat',
                'slug' => 'wedding-waistcoat',
                'description' => 'Elegant waistcoat for formal occasions',
                'category' => 'waistcoat',
                'gender' => 'male',
                'price' => 350,
                'is_active' => true,
                'display_order' => 7,
            ],
            
            // Women's Designs
            [
                'name' => 'Simple Kameez',
                'slug' => 'simple-kameez',
                'description' => 'Simple and elegant kameez for daily wear',
                'category' => 'kameez',
                'gender' => 'female',
                'price' => 200,
                'is_active' => true,
                'display_order' => 8,
            ],
            [
                'name' => 'Embroidered Kameez',
                'slug' => 'embroidered-kameez',
                'description' => 'Beautiful embroidered kameez for parties',
                'category' => 'kameez',
                'gender' => 'female',
                'price' => 400,
                'is_active' => true,
                'display_order' => 9,
            ],
            [
                'name' => 'Frock Dress',
                'slug' => 'frock-dress',
                'description' => 'Stylish frock dress for young girls',
                'category' => 'frock',
                'gender' => 'female',
                'price' => 180,
                'is_active' => true,
                'display_order' => 10,
            ],
            
            // Kids Designs
            [
                'name' => 'Kids Kurta Pajama',
                'slug' => 'kids-kurta-pajama',
                'description' => 'Comfortable kurta pajama for boys',
                'category' => 'kurta',
                'gender' => 'kids',
                'price' => 120,
                'is_active' => true,
                'display_order' => 11,
            ],
            [
                'name' => 'Kids Frock',
                'slug' => 'kids-frock',
                'description' => 'Cute frock for little girls',
                'category' => 'frock',
                'gender' => 'kids',
                'price' => 100,
                'is_active' => true,
                'display_order' => 12,
            ],
        ];

        foreach ($designs as $design) {
            Design::create($design);
        }
    }
}