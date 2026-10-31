<?php

namespace App\Livewire\Auth;

use Livewire\Attributes\On;
use Livewire\Component;

class AuthModal extends Component
{
    public bool $showLogin = false;

    public bool $showRegister = false;

    public string $redirectTo = '';

    #[On('show-login-modal')]
    public function openLogin(string $redirectTo = ''): void
    {
        $this->redirectTo = $redirectTo;
        $this->showLogin = true;
        $this->showRegister = false;
    }

    #[On('show-register-modal')]
    public function openRegister(string $redirectTo = ''): void
    {
        $this->redirectTo = $redirectTo;
        $this->showRegister = true;
        $this->showLogin = false;
    }

    #[On('switch-to-login')]
    public function switchToLogin(): void
    {
        $this->showLogin = true;
        $this->showRegister = false;
    }

    #[On('switch-to-register')]
    public function switchToRegister(): void
    {
        $this->showRegister = true;
        $this->showLogin = false;
    }

    #[On('auth-login-success')]
    public function handleLoginSuccess(string $redirectTo = ''): void
    {
        $this->showLogin = false;
        $this->showRegister = false;

        if ($redirectTo) {
            $this->redirect($redirectTo, navigate: false);
        }
    }

    #[On('close-auth-modal')]
    public function close(): void
    {
        $this->showLogin = false;
        $this->showRegister = false;
        $this->redirectTo = '';
    }

    public function render()
    {
        return view('livewire.auth.auth-modal');
    }
}
