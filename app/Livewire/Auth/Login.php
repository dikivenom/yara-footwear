<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class Login extends Component
{
    public string $email      = '';
    public string $password   = '';
    public string $redirectTo = '';

    public function login(): void
    {
        // Rate limit gabungan: per email+IP (mencegah brute force akun tertentu)
        $emailKey = 'login.' . str($this->email)->lower() . '.' . request()->ip();
        // Rate limit per IP saja (mencegah credential stuffing lintas akun)
        $ipKey = 'login-ip.' . request()->ip();

        // Hitung SEMUA percobaan di awal — termasuk yang gagal validasi
        RateLimiter::hit($emailKey, 60);
        RateLimiter::hit($ipKey, 60);

        if (RateLimiter::tooManyAttempts($emailKey, 5)) {
            $seconds = RateLimiter::availableIn($emailKey);
            $this->addError('email', "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.");
            return;
        }

        if (RateLimiter::tooManyAttempts($ipKey, 20)) {
            $seconds = RateLimiter::availableIn($ipKey);
            $this->addError('email', "Terlalu banyak percobaan dari perangkat ini. Coba lagi dalam {$seconds} detik.");
            return;
        }

        $this->validate([
            'email'    => 'required|email:rfc|max:255',
            'password' => 'required|min:8|max:128',
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'email.max'         => 'Email terlalu panjang.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min'      => 'Kata sandi minimal 8 karakter.',
            'password.max'      => 'Kata sandi maksimal 128 karakter.',
        ]);

        if (Auth::attempt(['email' => $this->email, 'password' => $this->password])) {
            session()->regenerate();

            RateLimiter::clear($emailKey);
            RateLimiter::clear($ipKey);

            $this->reset(['email', 'password']);
            $this->resetErrorBag();

            $this->dispatch('auth-login-success',
                redirectTo: $this->redirectTo ?: route('account')
            );
            $this->dispatch('close-auth-modal');
        } else {
            $remaining = RateLimiter::remaining($emailKey, 5);
            $message   = $remaining > 0
                ? "Email atau password salah. Sisa percobaan: {$remaining}."
                : 'Terlalu banyak percobaan. Coba lagi dalam 60 detik.';

            $this->addError('email', $message);
        }
    }

    public function switchToRegister(): void
    {
        $this->reset(['email', 'password']);
        $this->resetErrorBag();
        $this->dispatch('switch-to-register');
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}