<?php

namespace App\Livewire;

use Livewire\Component;

class CheckoutFinish extends Component
{
    public string $status = 'pending';

    public function mount(): void
    {
        $this->status = request()->query('status', 'pending');
    }

    public function render()
    {
        return view('livewire.checkout-finish')
            ->layout('layouts.app');
    }
}