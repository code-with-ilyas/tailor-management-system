<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        // Demo data must never seed in production.
        if (app()->environment('production')) {
            return;
        }

        $customers = [
            [
                'name' => 'Ahmed Khan',
                'email' => 'ahmed@example.com',
                'phone' => '0501234561',
                'address' => 'Bur Dubai, Dubai',
                'city' => 'Dubai',
            ],
            [
                'name' => 'Fatima Ali',
                'email' => 'fatima@example.com',
                'phone' => '0501234562',
                'address' => 'Deira, Dubai',
                'city' => 'Dubai',
            ],
            [
                'name' => 'Omar Hassan',
                'email' => 'omar@example.com',
                'phone' => '0501234563',
                'address' => 'Jumeirah, Dubai',
                'city' => 'Dubai',
            ],
            [
                'name' => 'Sara Mahmood',
                'email' => 'sara@example.com',
                'phone' => '0501234564',
                'address' => 'Al Nahda, Sharjah',
                'city' => 'Sharjah',
            ],
            [
                'name' => 'Yusuf Ibrahim',
                'email' => 'yusuf@example.com',
                'phone' => '0501234565',
                'address' => 'Al Ain, Abu Dhabi',
                'city' => 'Abu Dhabi',
            ],
        ];

        foreach ($customers as $customer) {
            Customer::create($customer);
        }
    }
}