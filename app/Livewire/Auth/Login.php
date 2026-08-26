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
    $key = 'login.' . str($this->email)->lower() . '.' . request()->ip();

    if (RateLimiter::tooManyAttempts($key, 5)) {
        $seconds = RateLimiter::availableIn($key);
        $this->addError('email', "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.");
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
        RateLimiter::clear($key);

        $this->reset(['email', 'password']);
        $this->resetErrorBag();

        $this->dispatch('auth-login-success',
            redirectTo: $this->redirectTo ?: route('account')
        );
        $this->dispatch('close-auth-modal');
    } else {
        RateLimiter::hit($key, 60);

        $remaining = RateLimiter::remaining($key, 5);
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