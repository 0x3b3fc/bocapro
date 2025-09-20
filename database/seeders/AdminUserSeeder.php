<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create admin user
        User::firstOrCreate(
            ['email' => 'admin@smartshop.com'],
            [
                'name' => 'SmartShop Admin',
                'email' => 'admin@smartshop.com',
                'password' => Hash::make('password'),
                'is_admin' => true,
                'email_verified_at' => now(),
            ]
        );

        // Create a test customer
        User::firstOrCreate(
            ['email' => 'customer@smartshop.com'],
            [
                'name' => 'Test Customer',
                'email' => 'customer@smartshop.com',
                'password' => Hash::make('password'),
                'is_admin' => false,
                'email_verified_at' => now(),
            ]
        );

        $this->command->info('Admin and test users created successfully!');
        $this->command->info('Admin Login: admin@smartshop.com / password');
        $this->command->info('Customer Login: customer@smartshop.com / password');
    }
}
