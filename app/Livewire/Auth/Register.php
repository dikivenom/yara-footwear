<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;


class Register extends Component
{
    public string $name            = '';
    public string $email           = '';
    public string $password        = '';
    public string $passwordConfirmation = '';
    public string $redirectTo      = '';

    public function register(): void
    {
        \Log::info('Register method called', ['email' => $this->email]);
        $key = 'register.' . request()->ip();

        // Hitung SEMUA percobaan (termasuk yang gagal validasi) — mencegah spam
        // RateLimiter::hit($key, 600); // decay 10 menit

        // if (RateLimiter::tooManyAttempts($key, 5)) {
        //     $seconds = RateLimiter::availableIn($key);
        //     $this->addError('email', "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.");
        //     return;
        // }

        $this->validate([
            'name'            => 'required|string|min:2|max:100|regex:/^[\pL\s\-]+$/u',
            'email'           => 'required|email:rfc,dns,spoof,filter|max:255|unique:users,email',
            'password'        => 'required|min:8|max:128|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/',
            'passwordConfirmation' => 'required|same:password',
        ], [
            'name.required'            => 'Nama lengkap wajib diisi.',
            'name.min'                 => 'Nama minimal 2 karakter.',
            'name.max'                 => 'Nama maksimal 100 karakter.',
            'name.regex'               => 'Nama hanya boleh berisi huruf, spasi, dan tanda hubung.',
            'email.required'           => 'Email wajib diisi.',
            'email.email'              => 'Format email tidak valid.',
            'email.max'                => 'Email terlalu panjang.',
            'email.unique'             => 'Email sudah terdaftar.',
            'password.required'        => 'Kata sandi wajib diisi.',
            'password.min'             => 'Kata sandi minimal 8 karakter.',
            'password.max'             => 'Kata sandi maksimal 128 karakter.',
            'password.regex'           => 'Kata sandi harus mengandung huruf besar, huruf kecil, dan angka.',
            'passwordConfirmation.required' => 'Konfirmasi kata sandi wajib diisi.',
            'passwordConfirmation.same'     => 'Konfirmasi kata sandi tidak sesuai.',
        ]);

        $user = User::create([
            'name'     => trim($this->name),
            'email'    => strtolower(trim($this->email)),
            'password' => Hash::make($this->password),
            'role'     => 'customer',
        ]);

        Auth::login($user);
        session()->regenerate();

        // Reset rate limiter setelah registrasi berhasil
        RateLimiter::clear($key);

        $this->reset(['name', 'email', 'password', 'passwordConfirmation']);
        $this->resetErrorBag();

        $this->dispatch('auth-login-success',
            redirectTo: $this->redirectTo ?: route('account')
        );
        $this->dispatch('close-auth-modal');
    }

    public function switchToLogin(): void
    {
        $this->reset(['name', 'email', 'password', 'passwordConfirmation']);
        $this->resetErrorBag();
        $this->dispatch('switch-to-login');
    }

    public function render()
    {
        return view('livewire.auth.register');
    }
}