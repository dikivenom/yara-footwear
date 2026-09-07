<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'dito@gmail.com'],
            [
                'name' => 'Dito',
                'password' => Hash::make('Password123'),
                'role' => 'customer',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'diki@gmail.com'],
            [
                'name' => 'Diki',
                'password' => Hash::make('Password123'),
                'role' => 'customer',
                'email_verified_at' => now(),
            ]
        );
    }
}