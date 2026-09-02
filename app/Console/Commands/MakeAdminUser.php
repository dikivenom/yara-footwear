<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class MakeAdminUser extends Command
{
    protected $signature = 'make:admin-user
                            {--name= : Nama admin}
                            {--email= : Email admin}
                            {--password= : Password admin}';

    protected $description = 'Buat user dengan role admin untuk akses Filament panel';

    public function handle(): int
    {
        $name     = $this->option('name') ?? $this->ask('Nama');
        $email    = $this->option('email') ?? $this->ask('Email');
        $password = $this->option('password') ?? $this->secret('Password');

        if (User::where('email', $email)->exists()) {
            $this->error('Email sudah terdaftar.');
            return self::FAILURE;
        }

        User::create([
            'name'     => $name,
            'email'    => $email,
            'password' => Hash::make($password),
            'role'     => 'admin',
        ]);

        $this->info("Admin user '{$email}' berhasil dibuat.");
        return self::SUCCESS;
    }
}