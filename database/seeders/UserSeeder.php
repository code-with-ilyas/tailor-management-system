<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Super Admin',
            'email' => 'admin@tailor.com',
            'password' => Hash::make('admin123'),
            'phone' => '03001234567',
            'address' => 'Main Branch, Dubai',
            'role' => 'admin',
            'is_active' => true
        ]);

        User::create([
            'name' => 'Store Manager',
            'email' => 'manager@tailor.com',
            'password' => Hash::make('manager123'),
            'phone' => '03001234568',
            'address' => 'Main Branch, Dubai',
            'role' => 'manager',
            'is_active' => true
        ]);

        User::create([
            'name' => 'Master Tailor Ahmed',
            'email' => 'tailor@tailor.com',
            'password' => Hash::make('tailor123'),
            'phone' => '03001234569',
            'address' => 'Main Branch, Dubai',
            'role' => 'tailor',
            'is_active' => true
        ]);

        User::create([
            'name' => 'Cashier Ali',
            'email' => 'cashier@tailor.com',
            'password' => Hash::make('cashier123'),
            'phone' => '03001234570',
            'address' => 'Main Branch, Dubai',
            'role' => 'cashier',
            'is_active' => true
        ]);
    }
}