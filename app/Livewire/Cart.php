<?php

namespace App\Livewire;

use App\Models\User;
use App\Services\CartService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('layouts.app')]
class Cart extends Component
{
    public bool $shouldSyncCart = false;
    // Modal
    public bool $showLoginModal    = false;
    public bool $showRegisterModal = false;

    // Login
    public string $loginEmail    = '';
    public string $loginPassword = '';

    // Register
    public string $registerName                  = '';
    public string $registerEmail                 = '';
    public string $registerPassword              = '';
    public string $registerPasswordConfirmation = '';

    #[On('cart-updated')]
    public function refreshCart(): void
    {
        // Force re-render
    }

    public function updateQuantity(string|int $variantId, int $quantity): void
    {
        app(CartService::class)->updateQuantity((int) $variantId, $quantity);
        $this->dispatch('cart-updated');
    }

    public function deleteItem(string|int $variantId): void
    {
        app(CartService::class)->removeItem((int) $variantId);
        $this->dispatch('cart-updated');
    }

    public function syncLocalCartAndCheckout(array $items)
    {
        if (empty($items)) {
            return redirect()->route('checkout');
        }

        app(CartService::class)
            ->replaceWithLocalCart($items);

        $this->dispatch('clear-local-cart');

        return redirect()->route('checkout');
    }

    public function login(): void
{
    $this->validate([
        'loginEmail'    => 'required|email',
        'loginPassword' => 'required',
    ]);

    if (! Auth::attempt([
        'email' => $this->loginEmail,
        'password' => $this->loginPassword,
    ])) {
        $this->addError('loginEmail', 'Email atau password salah.');
        return;
    }

    session()->regenerate();

    $this->showLoginModal = false;
    $this->resetLoginForm();

   $this->shouldSyncCart = true;
}

   public function register(): void
{
    $this->validate([
        'registerName'                  => 'required|string|max:255',
        'registerEmail'                 => 'required|email|unique:users,email',
        'registerPassword'              => 'required|min:8',
        'registerPasswordConfirmation'  => 'required|same:registerPassword',
    ], [
        'registerName.required'                  => 'Nama lengkap wajib diisi.',
        'registerEmail.required'                 => 'Email wajib diisi.',
        'registerEmail.unique'                   => 'Email sudah terdaftar.',
        'registerPassword.required'              => 'Kata sandi wajib diisi.',
        'registerPassword.min'                   => 'Kata sandi minimal 8 karakter.',
        'registerPasswordConfirmation.required'  => 'Konfirmasi kata sandi wajib diisi.',
        'registerPasswordConfirmation.same'      => 'Konfirmasi kata sandi tidak sesuai.',
    ]);

    $user = User::create([
        'name'     => $this->registerName,
        'email'    => $this->registerEmail,
        'password' => Hash::make($this->registerPassword),
    ]);

    Auth::login($user);

    session()->regenerate();

    $this->showRegisterModal = false;
    $this->resetRegisterForm();

    // Trigger watcher Livewire
    $this->shouldSyncCart = true;
}

    protected function mergeSessionCart(): void
    {
        $sessionCart = session('cart', []);
        if (empty($sessionCart)) return;

        $cart = Auth::user()->cart()->firstOrCreate([]);

        foreach ($sessionCart as $key => $item) {
            if (!str_starts_with($key, 'variant_')) continue;

            $variantId = $item['variant_id'] ?? null;
            $quantity  = $item['quantity'] ?? 1;
            if (!$variantId) continue;

            $cartItem = $cart->cartItems()->where('product_variant_id', $variantId)->first();
            if ($cartItem) {
                $cartItem->increment('quantity', $quantity);
            } else {
                $cart->cartItems()->create([
                    'product_variant_id' => $variantId,
                    'quantity'           => $quantity,
                ]);
            }
        }

        session()->forget('cart');
    }

    public function showLogin(): void
    {
        $this->showLoginModal = true;
        $this->showRegisterModal = false;
        $this->resetRegisterForm();
    }

    public function showRegister(): void
    {
        $this->showRegisterModal = true;
        $this->showLoginModal = false;
        $this->resetLoginForm();
    }

    public function hideLogin(): void
    {
        $this->showLoginModal = false;
        $this->resetLoginForm();
    }

    public function hideRegister(): void
    {
        $this->showRegisterModal = false;
        $this->resetRegisterForm();
    }

    private function resetLoginForm(): void
    {
        $this->loginEmail = '';
        $this->loginPassword = '';
    }

    private function resetRegisterForm(): void
    {
        $this->registerName = '';
        $this->registerEmail = '';
        $this->registerPassword = '';
        $this->registerPasswordConfirmation = '';
    }

    public function render()
    {
        $cartService = app(CartService::class);
        $items       = $cartService->getItems();

        return view('livewire.cart', [
            'cartItems' => $items,
            'total'     => $cartService->getSubtotal(),
            'count'     => $cartService->getCount(),
        ]);
    }
}
