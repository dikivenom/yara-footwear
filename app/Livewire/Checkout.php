<?php

namespace App\Livewire;

use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\MidtransService;
use App\Services\RajaOngkirService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;


#[Layout('layouts.app')]
class Checkout extends Component
{
    // Customer info
    public string $name     = '';
    public string $phone    = '';
    public string $email    = '';
    public string $address  = '';
    public string $postCode = '';

    // Shipping
    public string $provinceId       = '';
    public string $cityId           = '';
    public string $courier          = 'jne';
    public ?int   $selectedShipping = null;
    public string $selectedService  = '';
    public string $selectedEtd      = '';
    public array  $provinces        = [];
    public array  $cities           = [];
    public array  $shippingCosts    = [];

    // Promo
    public string $promoCode    = '';
    public bool   $promoApplied = false;
    public string $promoMessage = '';
    public int    $discount     = 0;
    public ?int   $promoCodeId  = null;

   public function mount(): void
{
    
 
    $user = Auth::user();

    $this->name  = $user->name ?? '';
    $this->email = $user->email ?? '';

    // Load provinces
    $this->provinces = app(RajaOngkirService::class)->getProvinces();
}
    public function updatedProvinceId(): void
    {
        $this->cityId           = '';
        $this->cities           = [];
        $this->shippingCosts    = [];
        $this->selectedShipping = null;
        $this->selectedService  = '';
        $this->postCode         = '';

        if (!$this->provinceId) return;

        $this->cities = app(RajaOngkirService::class)->getCities((string) $this->provinceId);
    }

    public function updatedCityId(): void
    {
        // Auto-fill kode pos
        $city = collect($this->cities)->firstWhere('id', (int) $this->cityId);
        if ($city && !empty($city['zip_code']) && $city['zip_code'] !== '0') {
            $this->postCode = $city['zip_code'];
        }

        $this->calculateShipping();
    }

    public function updatedCourier(): void
    {
        $this->calculateShipping();
    }

    public function calculateShipping(): void
    {
        if (!$this->cityId) return;

        $this->selectedShipping = null;
        $this->selectedService  = '';

        $weight = 500; // gram default, bisa dihitung dari cart

        $this->shippingCosts = app(RajaOngkirService::class)->calculateShipping(
            config('services.rajaongkir.origin_city_id'),
            $this->cityId,
            $weight,
            $this->courier
        );
    }

    public function selectShipping(int $cost, string $service, string $etd): void
    {
        $this->selectedShipping = $cost;
        $this->selectedService  = $service;
        $this->selectedEtd      = $etd;
    }

    public function applyPromoCode(): void
    {
        try {
            $result = app(CheckoutService::class)->applyPromoCode(
                strtoupper($this->promoCode),
                app(CartService::class)->getSubtotal()
            );

            $this->discount     = $result['discount'];
            $this->promoCodeId  = $result['promo']->id;
            $this->promoApplied = true;
            $this->promoMessage = 'Voucher Promo Rp ' . number_format($result['discount'], 0, ',', '.') . ' berhasil diterapkan';
        } catch (\Exception $e) {
            $this->promoMessage = $e->getMessage();
        }
    }

    public function removePromo(): void
    {
        $this->promoCode    = '';
        $this->promoApplied = false;
        $this->promoMessage = '';
        $this->discount     = 0;
        $this->promoCodeId  = null;
    }

    public function processCheckout(): void
    {
        $this->validate([
            'name'             => 'required|string|max:255',
            'phone'            => 'required|string|max:20',
            'email'            => 'required|email',
            'address'          => 'required|string',
            'provinceId'       => 'required',
            'cityId'           => 'required',
            'postCode'         => 'required',
            'selectedShipping' => 'required|numeric',
        ], [
            'name.required'             => 'Nama wajib diisi.',
            'phone.required'            => 'Nomor telepon wajib diisi.',
            'email.required'            => 'Email wajib diisi.',
            'address.required'          => 'Alamat wajib diisi.',
            'provinceId.required'       => 'Provinsi wajib dipilih.',
            'cityId.required'           => 'Kota wajib dipilih.',
            'postCode.required'         => 'Kode pos wajib diisi.',
            'selectedShipping.required' => 'Pilih layanan pengiriman.',
        ]);

        try {
            $order = app(CheckoutService::class)->createOrder(
                customerData: [
                    'name'      => $this->name,
                    'phone'     => $this->phone,
                    'email'     => $this->email,
                    'address'   => $this->address,
                    'city' => collect($this->cities)->firstWhere('id', (int) $this->cityId)['name'] ?? $this->cityId,
                    'post_code' => $this->postCode,
                ],
                deliveryFee: $this->selectedShipping,
                discount: $this->discount,
                promoCodeId: $this->promoCodeId,
            );

            $snapData = app(MidtransService::class)->createSnapToken($order);

            $this->dispatch('open-midtrans-snap', token: $snapData['snap_token']);
            $this->dispatch('cart-updated');
        } catch (\Exception $e) {
            $this->addError('checkout', $e->getMessage());
        }
    }

    public function render()
    {
        $cartService = app(CartService::class);
        $subtotal    = $cartService->getSubtotal();
        $grandTotal  = max(0, $subtotal + ($this->selectedShipping ?? 0) - $this->discount);

        return view('livewire.checkout', [
            'cartItems'  => $cartService->getItems(),
            'subtotal'   => $subtotal,
            'grandTotal' => $grandTotal,
        ]);
    }
}
