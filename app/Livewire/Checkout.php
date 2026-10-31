<?php

namespace App\Livewire;

use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\MidtransService;
use App\Services\RajaOngkirService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Checkout extends Component
{
    // Key session untuk draft form (dipulihkan otomatis kalau user refresh).
    protected string $draftSessionKey = 'checkout_draft';

    public bool $isAutoFilling = false; // true saat provinceId/cityId diisi otomatis (dari kode pos/draft), supaya updatedX() lain tidak ikut mereset

    public bool $isProcessingCheckout = false; // Guard anti double-submit

    // Customer info
    public string $name = '';
    public string $phone = '';

    #[Locked] // Email tidak bisa diubah dari client-side apapun caranya
    public string $email = '';

    public string $address = '';
    public string $postCode = '';

    // Checkout mode
    public bool $isBuyNow = false;

    // Shipping
    public string $provinceId = '';
    public string $cityId = '';
    public string $courier = 'jne';
    public ?int $selectedShipping = null;
    public string $selectedService = '';
    public string $selectedEtd = '';

    public array $provinces = [];
    public array $cities = [];
    public array $shippingCosts = [];

    // Promo
    public string $promoCode = '';
    public bool $promoApplied = false;
    public string $promoMessage = '';
    public int $productDiscount = 0;
    public int $shippingDiscount = 0;
    public bool $isFreeShipping = false;
    public ?int $promoCodeId = null;

    // === LIFECYCLE ===

    public function mount(): void
    {
        $user = Auth::user();

        $this->name = $user->name ?? '';
        $this->email = $user->email ?? ''; // Email dikunci, selalu ikut akun login

        $cartService = app(CartService::class);

        // Sumber kebenaran checkout mode adalah checkout_mode, bukan sekadar
        // ada/tidaknya session buy_now (karena buy_now bisa "nyisa" dari
        // percobaan sebelumnya).
        $this->isBuyNow = $cartService->getCheckoutMode() === 'buy_now'
            && $cartService->getBuyNowItem() !== null;

        $this->provinces = app(RajaOngkirService::class)->getProvinces();

        $this->restoreDraft(); // Pulihkan input yang sempat diisi sebelum refresh/tutup tab
    }

    // Dipanggil Livewire setiap property berubah — dipakai untuk auto-save draft.
    public function updated($property): void
    {
        if (in_array($property, ['phone', 'address', 'postCode', 'provinceId', 'cityId', 'courier'])) {
            $this->saveDraft();
        }
    }

    // === DRAFT (persist form saat refresh) ===

    // Simpan input yang sudah diisi user ke session, supaya tidak hilang saat refresh.
    protected function saveDraft(): void
    {
        session([
            $this->draftSessionKey => [
                'phone' => $this->phone,
                'address' => $this->address,
                'postCode' => $this->postCode,
                'provinceId' => $this->provinceId,
                'cityId' => $this->cityId,
                'courier' => $this->courier,
            ],
        ]);
    }

    // Pulihkan draft dari session (kalau ada) saat komponen dimuat ulang.
    protected function restoreDraft(): void
    {
        $draft = session($this->draftSessionKey);

        if (!$draft) {
            return;
        }

        $this->phone = $draft['phone'] ?? '';
        $this->address = $draft['address'] ?? '';
        $this->postCode = $draft['postCode'] ?? '';
        $this->provinceId = $draft['provinceId'] ?? '';
        $this->courier = $draft['courier'] ?? 'jne';

        // Muat ulang daftar kota supaya dropdown Kota tidak kosong
        // padahal provinceId sudah terisi dari draft.
        if ($this->provinceId) {
            $this->cities = app(RajaOngkirService::class)->getCities($this->provinceId);
            $this->cityId = $draft['cityId'] ?? '';
        }

        // Hitung ulang ongkir kalau kota sudah terisi dari draft.
        if ($this->cityId) {
            $this->calculateShipping();
        }
    }

    // Hapus draft — dipanggil setelah checkout berhasil, supaya form
    // bersih lagi untuk transaksi berikutnya.
    protected function clearDraft(): void
    {
        session()->forget($this->draftSessionKey);
    }

    // === ALAMAT & WILAYAH ===

    public function updatedPostCode(): void
    {
        if (strlen($this->postCode) < 5) {
            return; // Hanya cari kalau kode pos sudah 5 digit
        }

        $this->resetErrorBag('postCode');

        // Rate limit: cegah spam request ke API eksternal (RajaOngkir)
        // lewat pemanggilan Livewire yang dimodifikasi berulang-ulang.
        $rateLimitKey = 'search-postcode:' . (auth()->id() ?? request()->ip());

        if (RateLimiter::tooManyAttempts($rateLimitKey, 20)) {
            $this->addError('postCode', 'Terlalu banyak percobaan. Coba lagi dalam beberapa saat.');

            return;
        }

        RateLimiter::hit($rateLimitKey, 60);

        $rajaOngkir = app(RajaOngkirService::class);
        $result = $rajaOngkir->searchByPostalCode($this->postCode);

        if (!$result) {
            $this->addError('postCode', 'Kode pos tidak ditemukan. Silakan pilih Provinsi/Kota manual.');

            return;
        }

        $this->isAutoFilling = true;

        // domestic-destination tidak memberikan province_id/city_id,
        // jadi dicocokkan lewat nama wilayah dari response API.
        $province = $rajaOngkir->findProvinceByName($result['province_name']);

        if (!$province) {
            $this->isAutoFilling = false;
            $this->addError('postCode', 'Provinsi dari kode pos tidak dapat ditemukan.');

            return;
        }

        $this->provinceId = (string) $province['id'];
        $this->cities = $rajaOngkir->getCities($this->provinceId);

        $city = $rajaOngkir->findCityByName($this->provinceId, $result['city_name']);

        if (!$city) {
            $this->isAutoFilling = false;
            $this->addError('postCode', 'Kota dari kode pos tidak dapat ditemukan.');

            return;
        }

        $this->cityId = (string) $city['id'];
        $this->isAutoFilling = false;

        $this->calculateShipping();
    }

    public function updatedProvinceId(): void
    {
        if ($this->isAutoFilling) {
            return;
        }

        $this->cityId = '';
        $this->cities = [];
        $this->shippingCosts = [];
        $this->selectedShipping = null;
        $this->selectedService = '';
        $this->selectedEtd = '';
        // postCode TIDAK direset di sini kalau user pilih provinsi manual
        // setelah auto-fill gagal — biar input yang sudah diketik tidak hilang.

        if (!$this->provinceId) {
            return;
        }

        $this->cities = app(RajaOngkirService::class)->getCities((string) $this->provinceId);
    }

    public function updatedCityId(): void
    {
        if ($this->isAutoFilling) {
            $this->calculateShipping();

            return;
        }

        $city = collect($this->cities)->firstWhere('id', (int) $this->cityId);

        if ($city && !empty($city['zip_code']) && $city['zip_code'] !== '0') {
            $this->postCode = $city['zip_code']; // Auto-fill kode pos
        }

        $this->calculateShipping();
    }

    // === PENGIRIMAN ===

    public function updatedCourier(): void
    {
        $this->calculateShipping();
    }

    public function calculateShipping(): void
    {
        if (!$this->cityId) {
            return;
        }

        $this->selectedShipping = null;
        $this->selectedService = '';
        $this->selectedEtd = '';

        $this->recalculatePromoDiscount(); // Ongkir berubah/reset — diskon lama sudah tidak relevan

        $weight = 500; // Default sementara, nantinya bisa dihitung dari berat produk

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
        $this->selectedService = $service;
        $this->selectedEtd = $etd;

        $this->recalculatePromoDiscount(); // Ongkir baru dipilih — hitung ulang diskon supaya tidak "nyangkut"
    }

    // Format estimasi pengiriman: "0 day" -> "Same Day", "N day" -> "N hari".
    public function formatEtd(string $etd): string
    {
        $normalized = trim($etd);

        if (preg_match('/^(\d+)\s*day$/i', $normalized, $matches)) {
            $days = (int) $matches[1];

            return $days === 0 ? 'Same Day' : $days . ' hari';
        }

        return $etd; // Fallback kalau format tidak sesuai dugaan
    }

    // === PROMO CODE ===

    public function applyPromoCode(): void
    {
        $rateLimitKey = 'apply-promo:' . (auth()->id() ?? request()->ip());

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $this->resetPromoState('Terlalu banyak percobaan. Coba lagi dalam beberapa saat.');

            return;
        }

        RateLimiter::hit($rateLimitKey, 60);

        try {
            $subtotal = $this->getCurrentSubtotal();
            $shippingCost = (int) ($this->selectedShipping ?? 0);

            $result = app(CheckoutService::class)->applyPromoCode(
                strtoupper($this->promoCode),
                $subtotal,
                $shippingCost
            );

            $this->productDiscount = $result['product_discount'];
            $this->shippingDiscount = $result['shipping_discount'];
            $this->isFreeShipping = $result['is_free_shipping'];
            $this->promoCodeId = $result['promo']->id;
            $this->promoApplied = true;
            $this->promoMessage = $this->buildPromoSuccessMessage();

            RateLimiter::clear($rateLimitKey);
        } catch (\Exception $e) {
            $this->resetPromoState($e->getMessage());
        }
    }

    public function removePromo(): void
    {
        $this->promoCode = '';
        $this->resetPromoState('');
    }

    // Hitung ulang diskon promo terhadap subtotal & ongkir TERBARU. Wajib
    // dipanggil setiap kali ongkir berubah (ganti kurir/layanan/kota),
    // supaya tampilan diskon tidak "nyangkut" dari perhitungan lama.
    protected function recalculatePromoDiscount(): void
    {
        if (!$this->promoCodeId) {
            return;
        }

        try {
            $subtotal = $this->getCurrentSubtotal();
            $shippingCost = (int) ($this->selectedShipping ?? 0);

            $result = app(CheckoutService::class)->applyPromoCode(
                strtoupper($this->promoCode),
                $subtotal,
                $shippingCost
            );

            $this->productDiscount = $result['product_discount'];
            $this->shippingDiscount = $result['shipping_discount'];
            $this->isFreeShipping = $result['is_free_shipping'];
        } catch (\Exception $e) {
            // Promo sudah tidak valid untuk kombinasi baru ini (misal syarat
            // min_order tidak lagi terpenuhi) — lepas voucher dan beri tahu
            // user secara jelas, jangan biarkan angka lama menggantung.
            $this->resetPromoState('Pilihan pengiriman berubah — apply ulang vouchermu.');
        }
    }

    // Reset semua state voucher ke kondisi kosong, dengan pesan tertentu.
    protected function resetPromoState(string $message): void
    {
        $this->promoApplied = false;
        $this->promoCodeId = null;
        $this->productDiscount = 0;
        $this->shippingDiscount = 0;
        $this->isFreeShipping = false;
        $this->promoMessage = $message;
    }

    // Susun pesan sukses sesuai manfaat voucher yang benar-benar berlaku.
    protected function buildPromoSuccessMessage(): string
    {
        if ($this->isFreeShipping) {
            return 'Voucher berhasil diterapkan: Gratis Ongkir';
        }

        if ($this->shippingDiscount > 0) {
            return 'Voucher berhasil diterapkan: potongan ongkir Rp ' . number_format($this->shippingDiscount, 0, ',', '.');
        }

        if ($this->productDiscount > 0) {
            return 'Voucher berhasil diterapkan: potongan produk Rp ' . number_format($this->productDiscount, 0, ',', '.');
        }

        return 'Voucher berhasil diterapkan';
    }

    // === CHECKOUT ===

    public function processCheckout(): void
    {
        if ($this->isProcessingCheckout) {
            return; // Guard anti double-submit
        }

        $this->validate($this->checkoutRules(), $this->checkoutMessages());

        // Set flag SETELAH validasi lolos, supaya kalau validasi gagal,
        // Livewire tetap bisa re-render form seperti biasa (ValidationException
        // ditangani otomatis oleh Livewire sebelum baris ini tercapai).
        $this->isProcessingCheckout = true;

        try {
            $matchedShipping = $this->verifyShipping();

            if (!$matchedShipping) {
                $this->addError('selectedShipping', 'Layanan pengiriman tidak valid. Silakan pilih ulang.');

                return;
            }

            $verifiedDiscount = $this->verifyPromoDiscount();

            if ($verifiedDiscount === null) {
                $this->addError('checkout', 'Kode promo sudah tidak berlaku, silakan cek kembali.');

                return;
            }

            $order = $this->createOrder($verifiedDiscount);

            if ($this->isBuyNow) {
                app(CartService::class)->clearBuyNow();
            }

            $snapData = app(MidtransService::class)->createSnapToken($order);

            $this->clearDraft();

            $this->dispatch('open-midtrans-snap', token: $snapData['snap_token']);
            $this->dispatch('cart-updated');
        } catch (\Exception $e) {
            $this->addError('checkout', $e->getMessage());
        } finally {
            // Selalu reset flag, baik sukses maupun gagal, supaya user
            // bisa mencoba lagi kalau memang terjadi error.
            $this->isProcessingCheckout = false;
        }
    }

    protected function checkoutRules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:3',
                'max:100',
                'regex:/^[a-zA-Z\s\.\'\-]+$/u', // Hanya huruf, spasi, titik, apostrof, strip
            ],
            'phone' => [
                'required',
                'string',
                'regex:/^(\+62|62|0)8[1-9][0-9]{6,10}$/', // Format nomor HP Indonesia
            ],
            'email' => [
                'required',
                'string',
                'email:rfc,dns', // Format + cek domain benar-benar punya MX record
                'max:255',
            ],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'provinceId' => ['required', 'string', Rule::in(collect($this->provinces)->pluck('id')->map(fn ($id) => (string) $id))],
            'cityId' => ['required', 'string', Rule::in(collect($this->cities)->pluck('id')->map(fn ($id) => (string) $id))],
            'postCode' => ['required', 'digits:5'], // Kode pos Indonesia selalu 5 digit
            'selectedShipping' => ['required', 'numeric', 'min:0'],
            'selectedService' => ['required', 'string'],
        ];
    }

    protected function checkoutMessages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'name.min' => 'Nama minimal 3 karakter.',
            'name.regex' => 'Nama hanya boleh berisi huruf.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.regex' => 'Format nomor telepon tidak valid.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'address.required' => 'Alamat wajib diisi.',
            'address.min' => 'Alamat terlalu singkat, mohon lengkapi detail alamat.',
            'provinceId.required' => 'Provinsi wajib dipilih.',
            'provinceId.in' => 'Provinsi tidak valid.',
            'cityId.required' => 'Kota wajib dipilih.',
            'cityId.in' => 'Kota tidak valid.',
            'postCode.required' => 'Kode pos wajib diisi.',
            'postCode.digits' => 'Kode pos harus terdiri dari 5 digit angka.',
            'selectedShipping.required' => 'Pilih layanan pengiriman.',
            'selectedService.required' => 'Pilih layanan pengiriman.',
        ];
    }

    // Cocokkan selectedShipping ke opsi yang benar-benar dimuat dari
    // RajaOngkir, bukan sekadar angka yang lolos validasi numeric —
    // mencegah manipulasi harga ongkir lewat request yang dimodifikasi.
    protected function verifyShipping(): ?array
    {
        return collect($this->shippingCosts)->first(
            fn ($shipping) => (int) $shipping['cost'] === (int) $this->selectedShipping
                && $shipping['service'] === $this->selectedService
        );
    }

    // Hitung ulang diskon dari promoCodeId (bukan percaya property yang
    // sudah ada) supaya tidak bisa dimanipulasi lewat request yang
    // dimodifikasi langsung. Return null kalau promo ternyata sudah invalid.
    protected function verifyPromoDiscount(): ?int
    {
        if (!$this->promoCodeId) {
            return 0;
        }

        try {
            $subtotal = $this->getCurrentSubtotal();
            $shippingCost = (int) $this->selectedShipping;

            $promoResult = app(CheckoutService::class)->applyPromoCode(
                strtoupper($this->promoCode),
                $subtotal,
                $shippingCost
            );

            if ($promoResult['promo']->id !== $this->promoCodeId) {
                return null;
            }

            return $promoResult['product_discount'] + $promoResult['shipping_discount'];
        } catch (\Exception $e) {
            return null;
        }
    }

    protected function createOrder(int $verifiedDiscount)
    {
        $city = collect($this->cities)->firstWhere('id', (int) $this->cityId);

        return app(CheckoutService::class)->createOrder(
            customerData: [
                'name' => $this->name,
                'phone' => $this->phone,
                'email' => $this->email,
                'address' => $this->address,
                'city' => $city['name'] ?? $this->cityId,
                'post_code' => $this->postCode,
            ],
            deliveryFee: $this->selectedShipping,
            discount: $verifiedDiscount, // Pakai hasil verifikasi ulang, bukan property langsung
            promoCodeId: $this->promoCodeId,
            isBuyNow: $this->isBuyNow, // Agar CheckoutService mengambil item dari session buy_now, bukan Cart
        );
    }

    // === CART / SUBTOTAL ===

    protected function getCurrentSubtotal(): int
    {
        $cartService = app(CartService::class);

        if ($this->isBuyNow) {
            $item = $cartService->getBuyNowItem();

            if (!$item) {
                return 0;
            }

            $price = !empty($item['is_sale']) && !empty($item['sale_price'])
                ? (int) $item['sale_price']
                : (int) $item['price'];

            return $price * (int) $item['quantity'];
        }

        return $cartService->getSubtotal();
    }

    // Normalisasi satu item cart (DB maupun session guest/Buy Now) jadi
    // array siap-tampil untuk Blade.
    protected function prepareCartItemForDisplay($item): array
    {
        $isDb = !is_array($item);

        $product = $isDb ? $item->productVariant->product ?? null : null;

        $productName = $isDb ? $product->name ?? '-' : $item['product_name'];
        $price = $isDb ? (int) ($product->price ?? 0) : (int) $item['price'];
        $salePrice = $isDb ? $product->sale_price ?? null : $item['sale_price'] ?? null;
        $isSale = $isDb ? (bool) ($product->is_sale ?? false) : (bool) ($item['is_sale'] ?? false);
        $qty = $isDb ? $item->quantity : $item['quantity'];
        $color = $isDb ? $item->productVariant->color->name ?? '-' : $item['color'];
        $size = $isDb ? $item->productVariant->size->size ?? '-' : $item['size'];
        $colorId = $isDb ? $item->productVariant->color_id ?? null : null;

        $effectivePrice = $isSale && $salePrice ? (int) $salePrice : $price;
        $itemDiscount = $isSale && $salePrice ? ((int) $price - (int) $salePrice) * (int) $qty : 0;

        $colorImage = $isDb && $product
            ? $product->productColorImages?->firstWhere('color_id', $colorId)?->image
            : null;

        $thumbnail = $isDb
            ? ($colorImage ? Storage::url($colorImage) : $product->thumbnail_url ?? 'https://picsum.photos/300/300')
            : (Str::startsWith($item['thumbnail'], ['http://', 'https://']) ? $item['thumbnail'] : Storage::url($item['thumbnail']));

        return [
            'product_name' => $productName,
            'price' => $price,
            'sale_price' => $salePrice,
            'is_sale' => $isSale,
            'effective_price' => $effectivePrice,
            'item_discount' => $itemDiscount,
            'qty' => $qty,
            'color' => $color,
            'size' => $size,
            'thumbnail' => $thumbnail,
        ];
    }

    // Normalisasi seluruh cart items untuk Blade, sekaligus menghitung
    // total diskon produk (item_discount) dan total quantity.
    protected function prepareCartItemsForDisplay(Collection $cartItems): array
    {
        $prepared = collect($cartItems)->map(fn ($item) => $this->prepareCartItemForDisplay($item))->values();

        return [
            'items' => $prepared,
            'itemDiscountTotal' => (int) $prepared->sum('item_discount'),
            'totalQty' => (int) $prepared->sum('qty'),
        ];
    }

    // === RENDER ===

    public function render()
    {
        $cartService = app(CartService::class);

        if ($this->isBuyNow) {
            $buyNowItem = $cartService->getBuyNowItem();
            $cartItems = $buyNowItem ? collect([$buyNowItem]) : collect();

            $subtotal = $buyNowItem
                ? (!empty($buyNowItem['is_sale']) && !empty($buyNowItem['sale_price'])
                    ? (int) $buyNowItem['sale_price']
                    : (int) $buyNowItem['price']) * (int) $buyNowItem['quantity']
                : 0;
        } else {
            $cartItems = $cartService->getItems();
            $subtotal = $cartService->getSubtotal();
        }

        $displayData = $this->prepareCartItemsForDisplay($cartItems);

        // Total Harga (sebelum diskon produk) — mengikuti pola marketplace
        // pada umumnya: mulai dari harga asli, baru dikurangi bertahap.
        $originalTotal = $subtotal + $displayData['itemDiscountTotal'];

        $grandTotal = max(
            0,
            $subtotal + ($this->selectedShipping ?? 0) - $this->productDiscount - $this->shippingDiscount
        );

        return view('livewire.checkout', [
            'cartItems' => $displayData['items'],
            'itemDiscountTotal' => $displayData['itemDiscountTotal'],
            'totalQty' => $displayData['totalQty'],
            'originalTotal' => $originalTotal,
            'subtotal' => $subtotal,
            'grandTotal' => $grandTotal,
            'productDiscount' => $this->productDiscount,
            'shippingDiscount' => $this->shippingDiscount,
            'isFreeShipping' => $this->isFreeShipping,
        ]);
    }
}