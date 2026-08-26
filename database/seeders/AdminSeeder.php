<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    use WithoutModelEvents;
    /**
     * Run the database seeds.
     */
  public function run(): void
  
{
    $adminCount = User::where('role', 'admin')->count();

    if ($adminCount >= 2) {
        $this->command->info('Admin sudah mencapai batas maksimal (2), skip.');
        return;
    }
    User::create([
        'name'     => env('ADMIN_NAME', 'Admin Yara'),
        'email'    => env('ADMIN_EMAIL'),
        'password' => Hash::make(env('ADMIN_PASSWORD')),
        'role'     => 'admin',
    ]);

     $this->command->info('Admin berhasil dibuat. Total admin: ' . ($adminCount + 1));
}
}
