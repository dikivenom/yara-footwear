<?php

namespace App\Livewire;

use Aliziodev\Biteship\DTOs\Rate\RateRequest;
use Aliziodev\Biteship\Exceptions\ApiException;
use Aliziodev\Biteship\Facades\Biteship;
use Illuminate\Support\Facades\Cache;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\MidtransService;
use App\Models\Order;
use App\Support\ShipmentParcel;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Checkout extends Component
{
    // Key session untuk draft form (dipulihkan otomatis kalau user refresh).
    protected string $pendingOrderSessionKey = 'checkout_pending_order_id';
    protected string $draftSessionKey = 'checkout_draft';
    

    public bool $isProcessingCheckout = false; // Guard anti double-submit

    // Customer info
    public string $name = '';
    public string $phone = '';

    #[Locked] // Email tidak bisa diubah dari client-side apapun caranya
    public string $email = '';
public string $address = '';

#[Locked] public string $postCode = '';        // Blade sudah tidak punya input postCode, aman dikunci

// Checkout mode
#[Locked] public bool $isBuyNow = false;       // hanya diisi di mount()

// Shipping
#[Locked] public string $cityId = '';
#[Locked] public string $cityName = '';
#[Locked] public string $cityPostCode = '';
#[Locked] public array $areaResults = [];
public string $provinceName = '';
public string $postalQuery = '';
public string $regencyName = '';
public string $districtName = '';
public string $courier = 'jne';               // di-set lewat $set(), jangan dikunci
#[Locked] public ?int $selectedShipping = null;
#[Locked] public string $selectedService = '';
#[Locked] public string $selectedEtd = '';
#[Locked] public array $shippingCosts = [];
public ?float $destinationLat = null;
public ?float $destinationLng = null;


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

        $this->isBuyNow = $cartService->getCheckoutMode() === 'buy_now'
            && $cartService->getBuyNowItem() !== null;

        if ($this->redirectIfAlreadyPaid()) {
            return;
        }

        $this->restoreDraft(); // Pulihkan input yang sempat diisi sebelum refresh/tutup tab
    }

    // Dipanggil Livewire setiap property berubah — dipakai untuk auto-save draft.
    public function updated($property): void
    {
        if (in_array($property, ['name', 'phone', 'address', 'postCode', 'postalQuery', 'cityId', 'courier'])) {
            $this->saveDraft();
        }
    }

    // Simpan input yang sudah diisi user ke session, supaya tidak hilang saat refresh.
    protected function saveDraft(): void
    {
        session([
            $this->draftSessionKey => [
                'name' => $this->name,
                'phone' => $this->phone,
                'address' => $this->address,
                'postCode' => $this->postCode,
                'postalQuery' => $this->postalQuery,
                'cityId' => $this->cityId,
                'cityName' => $this->cityName,
                'cityPostCode' => $this->cityPostCode,
                'courier' => $this->courier,
                'provinceName' => $this->provinceName,
                'regencyName'  => $this->regencyName,
                'districtName' => $this->districtName,
                'destinationLat' => $this->destinationLat,
                'destinationLng' => $this->destinationLng,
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

        $this->name = $draft['name'] ?? $this->name;
        $this->phone = $draft['phone'] ?? '';
        $this->address = $draft['address'] ?? '';
        $this->postCode = $draft['postCode'] ?? '';
        $this->postalQuery = $draft['postalQuery'] ?? '';
        $this->cityId = $draft['cityId'] ?? '';
        $this->cityName = $draft['cityName'] ?? '';
        $this->cityPostCode = $draft['cityPostCode'] ?? '';
        $this->provinceName = $draft['provinceName'] ?? '';
$this->regencyName  = $draft['regencyName'] ?? '';
$this->districtName = $draft['districtName'] ?? '';
        $this->destinationLat = isset($draft['destinationLat']) ? (float) $draft['destinationLat'] : null;
        $this->destinationLng = isset($draft['destinationLng']) ? (float) $draft['destinationLng'] : null;
        $this->courier = $draft['courier'] ?? 'jne';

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

    // Kalau pesanan terakhir ternyata sudah dibayar (mis. halaman di-refresh saat popup
    // Midtrans terbuka), arahkan ke detail pesanan supaya tidak checkout dua kali.
    protected function redirectIfAlreadyPaid(): bool
    {
        $order = Order::where('id', session($this->pendingOrderSessionKey))
            ->where('user_id', Auth::id())
            ->where('payment_status', 'paid')
            ->whereIn('status', [Order::STATUS_PAID, Order::STATUS_PROCESSING])
            ->first();

        if (! $order) {
            return false;
        }

        session()->forget($this->pendingOrderSessionKey);

        // Keranjang berisi barang lain berarti belanja baru: jangan diarahkan.
        $cart = $this->cartSignature();

        if ($cart !== [] && $cart !== $this->orderSignature($order)) {
            return false;
        }

        $this->clearDraft();
        $this->redirect(route('orders.show', $order->order_code), navigate: true);

        return true;
    }

    // === ALAMAT & WILAYAH ===
protected function applyDestinationArea(array $area): void
{
    $this->cityId       = (string) $area['id'];
    $this->cityName     = (string) $area['name'];
    $this->regencyName  = (string) ($area['administrative_division_level_2_name'] ?? '');
    $this->districtName = (string) ($area['administrative_division_level_3_name'] ?? '');

    $this->cityPostCode = (string) ($area['postal_code'] ?? ($area['postal_codes'][0] ?? ''));
    $this->postCode     = $this->cityPostCode;
    $this->postalQuery  = $this->cityPostCode ?: $this->postalQuery;

    $this->areaResults = [];

    $this->resetErrorBag(['postalQuery', 'provinceName', 'districtName', 'cityId', 'postCode']);
    $this->saveDraft();
    $this->calculateShipping();
}

protected function clearDestinationArea(bool $keepText = false): void
{
    $this->cityId = '';
    $this->cityName = '';
    $this->cityPostCode = '';
    $this->postCode = '';

    if (! $keepText) {
        $this->regencyName = '';
        $this->districtName = '';
    }

    $this->destinationLat = null;
    $this->destinationLng = null;

    $this->shippingCosts = [];
    $this->selectedShipping = null;
    $this->selectedService = '';
    $this->selectedEtd = '';
    $this->saveDraft();
}
    // Pencarian bertahap: kata kunci lengkap dulu, lalu kata-kata awal
    // saja, dengan penyaringan lokal agar tetap relevan.
    protected function searchAreas(string $query): array
    {
        $tokens = explode(' ', mb_strtolower($query));

        $results = $this->fetchAreas($query);

        // Fallback: API kadang kosong untuk potongan kata di akhir
        // (mis. "Bogor Teng"), padahal "Bogor" punya hasil.
        for ($i = count($tokens) - 1; empty($results) && $i >= 1; $i--) {
            $results = $this->fetchAreas(implode(' ', array_slice($tokens, 0, $i)));

            $results = array_values(array_filter(
                $results,
                fn ($area) => $this->areaMatchesTokens($area, $tokens)
            ));
        }

        return array_slice($results, 0, 8);
    }

    // Hasil pencarian di-cache singkat supaya hemat kuota API.
    protected function fetchAreas(string $query): array
    {
        return Cache::remember(
            'biteship:areas:' . md5(mb_strtolower($query)),
            now()->addMinutes(10),
            fn () => collect(Biteship::maps()->areas($query))->values()->all()
        );
    }

    // Semua kata yang diketik harus ada di nama area atau kode pos.
    protected function areaMatchesTokens(array $area, array $tokens): bool
    {
        $haystack = mb_strtolower(($area['name'] ?? '') . ' ' . ($area['postal_code'] ?? ''));

        foreach ($tokens as $token) {
            if ($token !== '' && ! str_contains($haystack, $token)) {
                return false;
            }
        }

        return true;
    }

public function selectArea(string $areaId): void
{
    $area = collect($this->areaResults)->firstWhere('id', $areaId);

    if (! $area) {
        return;
    }

    $this->applyDestinationArea($area);
}

    // Daftar provinsi (Biteship tidak menyediakan endpoint daftar provinsi).
protected function provinces(): array
{
    return [
        'Aceh', 'Sumatera Utara', 'Sumatera Barat', 'Riau', 'Kepulauan Riau', 'Jambi',
        'Sumatera Selatan', 'Kepulauan Bangka Belitung', 'Bengkulu', 'Lampung',
        'DKI Jakarta', 'Banten', 'Jawa Barat', 'Jawa Tengah', 'DI Yogyakarta', 'Jawa Timur',
        'Bali', 'Nusa Tenggara Barat', 'Nusa Tenggara Timur',
        'Kalimantan Barat', 'Kalimantan Tengah', 'Kalimantan Selatan', 'Kalimantan Timur', 'Kalimantan Utara',
        'Sulawesi Utara', 'Gorontalo', 'Sulawesi Tengah', 'Sulawesi Barat', 'Sulawesi Selatan', 'Sulawesi Tenggara',
        'Maluku', 'Maluku Utara',
        'Papua', 'Papua Barat', 'Papua Barat Daya', 'Papua Selatan', 'Papua Tengah', 'Papua Pegunungan',
    ];
}

// Samakan penulisan provinsi ("DKI Jakarta" == "Jakarta", "DI Yogyakarta" == "Daerah Istimewa Yogyakarta").
protected function normalizeProvince(string $name): string
{
    $name = mb_strtolower($name);
    $name = preg_replace('/\b(provinsi|dki|di|daerah istimewa|daerah khusus ibukota)\b/u', '', $name);
    $name = trim(preg_replace('/\s+/', ' ', $name));

    return match ($name) {
        'kepulauan bangka belitung', 'bangka belitung' => 'bangka belitung',
        'nanggroe aceh darussalam', 'aceh' => 'aceh',
        default => $name,
    };
}

protected function sameProvince(string $a, string $b): bool
{
    $a = $this->normalizeProvince($a);
    $b = $this->normalizeProvince($b);

    return $a !== '' && $b !== '' && $a === $b;
}

public function updatedProvinceName(): void
{
    $this->resolveArea();
}

public function updatedPostalQuery(): void
{
    $this->postalQuery = preg_replace('/\D/', '', $this->postalQuery);
    $this->resolveArea();
}

// User mengetik Kota/Kecamatan manual: area lama dilepas, lalu cari saran baru.
public function updatedDistrictName(): void
{
    $this->searchAreaByText();
}

public function updatedRegencyName(): void
{
    $this->searchAreaByText();
}

// Batas pencarian area per pengguna (kode pos maupun teks) agar kuota Biteship aman.
protected function allowAreaSearch(string $errorField): bool
{
    $key = 'search-area:' . (auth()->id() ?? request()->ip());

    if (RateLimiter::tooManyAttempts($key, 30)) {
        $this->addError($errorField, 'Terlalu banyak pencarian. Coba lagi sebentar.');

        return false;
    }

    RateLimiter::hit($key, 60);

    return true;
}

protected function searchAreaByText(): void
{
    $this->resetErrorBag(['districtName', 'postalQuery']);
    $this->clearDestinationArea(keepText: true);
    $this->areaResults = [];

    $query = trim($this->districtName);

    if (! $this->provinceName || mb_strlen($query) < 3) {
        return;
    }

    if (! $this->allowAreaSearch('districtName')) {
        return;
    }

    try {
        $regency = mb_strtolower(trim($this->regencyName));

        $this->areaResults = collect($this->fetchAreas($query))
            ->filter(fn ($area) => $this->sameProvince(
                (string) ($area['administrative_division_level_1_name'] ?? ''),
                $this->provinceName
            ))
            ->filter(fn ($area) => $regency === '' || str_contains(
                mb_strtolower((string) ($area['administrative_division_level_2_name'] ?? '')),
                $regency
            ))
            ->take(8)
            ->values()
            ->all();
    } catch (\Throwable $e) {
        report($e);
        $this->addError('districtName', 'Gagal mencari area. Silakan coba lagi.');
    }
}

// Kode pos (5 digit) + provinsi => cari area di Biteship, saring sesuai provinsi.
protected function resolveArea(): void
{
    $this->resetErrorBag(['postalQuery', 'provinceName']);
    $this->clearDestinationArea();
    $this->areaResults = [];

    if (! $this->provinceName || strlen($this->postalQuery) !== 5) {
        return;
    }

    if (! in_array($this->provinceName, $this->provinces(), true)) {
        $this->addError('provinceName', 'Provinsi tidak valid.');

        return;
    }

    if (! $this->allowAreaSearch('postalQuery')) {
        return;
    }

    try {
        $matches = collect($this->fetchAreas($this->postalQuery))
            ->filter(function ($area) {
                $zips = array_filter([$area['postal_code'] ?? null, ...($area['postal_codes'] ?? [])]);

                return in_array($this->postalQuery, array_map('strval', $zips), true)
                    && $this->sameProvince(
                        (string) ($area['administrative_division_level_1_name'] ?? ''),
                        $this->provinceName
                    );
            })
            ->values()
            ->all();
    } catch (\Throwable $e) {
        report($e);
        $this->addError('postalQuery', 'Gagal mencari area. Silakan coba lagi.');

        return;
    }

    if (empty($matches)) {
        $this->addError('postalQuery', 'Kode pos tidak ditemukan di provinsi ini.');

        return;
    }

    if (count($matches) === 1) {
        $this->applyDestinationArea($matches[0]);

        return;
    }

    // Satu kode pos mencakup beberapa kecamatan: user memilih di dropdown Kecamatan.
    $this->areaResults = $matches;
    $this->regencyName = (string) ($matches[0]['administrative_division_level_2_name'] ?? '');
}
    // === PENGIRIMAN ===

    public function updatedCourier(): void
    {
        $this->calculateShipping();
    }

protected function calculateShipping(): void
{
    $key = 'calc-shipping:' . (auth()->id() ?? request()->ip());

    if (RateLimiter::tooManyAttempts($key, 30)) {
        $this->addError('selectedShipping', 'Terlalu banyak permintaan ongkir. Coba lagi sebentar.');
        return;
    }

    RateLimiter::hit($key, 60);

    $this->shippingCosts = [];
    $this->selectedShipping = null;
    $this->selectedService = '';
    $this->selectedEtd = '';
    $this->resetErrorBag('selectedShipping');

        if (! $this->cityId || ! $this->postCode) {
            return;
        }

        // Hanya kurir yang terdaftar di BITESHIP_COURIER_FILTER yang boleh dipakai.
        $allowed = $this->availableCouriers();

        if (! in_array($this->courier, $allowed, true)) {
            $this->courier = $allowed[0] ?? 'jne';
        }

        $this->recalculatePromoDiscount();

        if ($this->courier === 'gojek' && ($this->destinationLat === null || $this->destinationLng === null)) {
            $this->addError('selectedShipping', 'Kurir Gojek membutuhkan titik lokasi tujuan. Silakan pilih titik di peta atau gunakan lokasi saat ini.');

            return;
        }

        try {
            $request = (new RateRequest)
                ->defaultOrigin()
                ->destinationAreaId($this->cityId)
                ->destinationContact($this->name ?: 'Pelanggan', $this->phone ?: '080000000000')
                ->destinationAddress($this->address ?: $this->cityName)
                ->couriers([$this->courier]);

            if ($this->destinationLat !== null && $this->destinationLng !== null) {
                $request->destinationCoordinate($this->destinationLat, $this->destinationLng);
            }

            foreach ($this->shippingItems() as $item) {
                $request->addItem($item);
            }

            $response = Biteship::rates()->check($request);

            $this->shippingCosts = collect($response->pricing)
                ->map(fn ($rate) => [
                    'service'     => (string) (data_get($rate, 'courier_service_code') ?? data_get($rate, 'type') ?? ''),
                    'description' => (string) (data_get($rate, 'courier_service_name') ?? data_get($rate, 'courier_name') ?? ''),
                    'etd'         => (string) (data_get($rate, 'duration') ?? data_get($rate, 'etd') ?? '-'),
                    'cost'        => (int) data_get($rate, 'price', 0),
                ])
                ->filter(fn ($shipping) => $shipping['service'] !== '' && $shipping['cost'] > 0)
                ->values()
                ->all();
        } catch (ApiException $e) {
            report($e);

            $courierName = strtoupper($this->courier);

            $this->addError('selectedShipping', str_contains($e->getMessage(), 'No courier available')
                ? "Kurir {$courierName} tidak melayani alamat ini. Silakan pilih kurir lain."
                : "Kurir {$courierName} sedang tidak tersedia. Silakan pilih kurir lain.");
        } catch (\Throwable $e) {
            report($e);

            $this->addError('selectedShipping', 'Gagal menghitung ongkir. Silakan coba lagi.');
        }
    }

    // Susun item untuk cek ongkir dari isi keranjang / Buy Now yang sebenarnya.
    // Susun item untuk cek ongkir dari isi keranjang / Buy Now yang sebenarnya.
   protected function shippingItems(): array
{
    $cartService = app(CartService::class);

    $items = $this->isBuyNow
        ? collect([$cartService->getBuyNowItem()])->filter()
        : collect($cartService->getItems());

    $lines = $items
        ->map(fn ($item) => $this->prepareCartItemForDisplay($item))
        ->map(fn ($item) => [
            'name'  => $item['product_name'],
            'value' => (int) $item['effective_price'],
            'qty'   => (int) $item['qty'],
        ])
        ->values()
        ->all();

    return ShipmentParcel::items(
        $lines,
        config('biteship.default_item'),
        config('biteship.parcel_sizes', []),
    );
}
    

    // Kurir yang boleh dipilih, sesuai BITESHIP_COURIER_FILTER.
    protected function availableCouriers(): array
    {
        return array_values(array_filter(
            array_map('trim', explode(',', (string) config('biteship.default_courier.filter')))
        ));
    }

    public function setDestinationCoordinate(float $lat, float $lng): void
    {
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || ! $this->cityId) {
            $this->addError('selectedShipping', 'Titik lokasi tidak valid. Pilih area tujuan lalu tandai ulang di peta.');

            return;
        }

        $this->destinationLat = round($lat, 7);
        $this->destinationLng = round($lng, 7);
        $this->saveDraft();
        $this->calculateShipping();
    }

 public function selectShipping(string $service): void
{
    $option = collect($this->shippingCosts)->firstWhere('service', $service);

    if (! $option) {
        return;
    }

    $this->selectedShipping = (int) $option['cost'];
    $this->selectedService = $option['service'];
    $this->selectedEtd = $option['etd'];

    $this->recalculatePromoDiscount();
}

    // Format estimasi pengiriman: "0 day" -> "Same Day", "N day" -> "N hari".
    public function formatEtd(string $etd): string
    {
        $normalized = trim($etd);

        // Format Biteship: "1 - 2 days" atau "0 - 0 days" (same day)
        if (preg_match('/^(\d+)\s*-\s*(\d+)\s*days?$/i', $normalized, $matches)) {
            $min = (int) $matches[1];
            $max = (int) $matches[2];

            if ($min === 0 && $max === 0) {
                return 'Same Day';
            }

            return $min === $max ? "{$min} hari" : "{$min}-{$max} hari";
        }

        return $etd; // fallback kalau format tidak sesuai dugaan
    }

    // === PROMO CODE ===

    public function applyPromoCode(): void
    {
        $this->resetErrorBag('promoCode');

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
        $this->resetErrorBag('promoCode');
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

        $this->resetErrorBag('promoCode');
        $this->validate($this->checkoutRules(), $this->checkoutMessages());

        // Set flag SETELAH validasi lolos, supaya kalau validasi gagal,
        // Livewire tetap bisa re-render form seperti biasa (ValidationException
        // ditangani otomatis oleh Livewire sebelum baris ini tercapai).
        $this->isProcessingCheckout = true;

        try {
            $matchedShipping = $this->verifyShipping();

            if (!$matchedShipping) {
                $this->addError('selectedShipping', 'Layanan pengiriman tidak valid. Silakan pilih ulang.');
                $this->dispatch('checkout-error');

                return;
            }

            $verifiedDiscount = $this->verifyPromoDiscount();

            if ($verifiedDiscount === null) {
                $this->addError('promoCode', 'Kode promo sudah tidak berlaku.');
                $this->dispatch('checkout-error');

                return;
            }

            $order = $this->findReusableOrder($verifiedDiscount);

            if (!$order && $this->hasTooManyPendingOrders()) {
                $this->addError('checkout', 'Kamu masih punya beberapa pesanan yang belum dibayar. Selesaikan atau batalkan salah satunya di halaman Pesanan Saya dulu.');
                $this->dispatch('checkout-error');

                return;
            }

            if (!$order) {
                $order = $this->createOrder($verifiedDiscount);

                session([$this->pendingOrderSessionKey => $order->id]);
            }

            $snapData = app(MidtransService::class)->createSnapToken($order);

            $this->dispatch(
                'open-midtrans-snap',
                token: $snapData['snap_token'],
                order_id: $order->order_code,
            );
            $this->dispatch('cart-updated');
        } catch (\Exception $e) {
            $this->addError('checkout', $e->getMessage());
            $this->dispatch('checkout-error');
        } finally {
            // Selalu reset flag, baik sukses maupun gagal, supaya user
            // bisa mencoba lagi kalau memang terjadi error.
            $this->isProcessingCheckout = false;
        }
    }

    protected function checkoutRules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:100', 'regex:/^[a-zA-Z\s\.\'\-]+$/u'],
            'phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[1-9][0-9]{6,10}$/'],
            'email' => ['required', 'string', 'email:rfc,dns', 'max:255'],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'cityId' => ['required', 'string'], // area_id dari hasil search API, bukan daftar browse — tidak perlu Rule::in
            'postCode' => ['required', 'digits:5'],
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
            'cityId.required' => 'Pilih kecamatan dari daftar saran agar ongkir bisa dihitung.',
            'postCode.required' => 'Area yang dipilih tidak memiliki kode pos. Silakan pilih area lain.',
            'postCode.digits' => 'Area yang dipilih tidak memiliki kode pos yang valid. Silakan pilih area lain.',
            'selectedShipping.required' => 'Pilih layanan pengiriman.',
            'selectedService.required' => 'Pilih layanan pengiriman.',
        ];
    }

    // Cocokkan selectedShipping ke opsi yang benar-benar dimuat dari
    // Biteship, bukan sekadar angka yang lolos validasi numeric —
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

    // Cek apakah ada Order pending di session yang isinya masih identik
// dengan cart/Buy Now saat ini. Mencegah Order baru dibuat tiap klik
// "Bayar Sekarang" (misal karena popup Midtrans sempat tidak muncul
// dan user klik berkali-kali) — reuse Order yang sama selama kontennya
// belum berubah.
protected function findReusableOrder(int $verifiedDiscount): ?Order
{
    $orderId = session($this->pendingOrderSessionKey);

    if (!$orderId) {
        return null;
    }

    $order = Order::where('id', $orderId)
        ->where('user_id', Auth::id())
        ->where('status', Order::STATUS_PENDING)
        ->first();

    if (!$order || $order->expires_at?->isPast()) {
        session()->forget($this->pendingOrderSessionKey);

        return null;
    }

    $sameItems = $this->cartSignature() === $this->orderSignature($order);

    // Bukan cuma isi cart — ongkir/kurir/diskon yang dipakai juga harus
    // sama persis dengan yang tersimpan di Order lama. Kalau user sempat
    // ganti kurir/promo di antara dua klik "Bayar Sekarang", Order lama
    // tidak boleh direuse karena grand_total-nya sudah tidak relevan.
    $samePricing = (int) $order->delivery_fee === (int) $this->selectedShipping
        && (int) $order->discount === $verifiedDiscount
        && $order->courier === $this->courier
        && $order->shipping_service === $this->selectedService
        && $order->promo_code_id === $this->promoCodeId;

    // Alamat & kontak juga harus sama, kalau tidak barang terkirim ke alamat lama.
    $sameDestination = (string) $order->destination_area_id === $this->cityId
        && (string) $order->address === $this->address
        && (string) $order->post_code === $this->postCode
        && (string) $order->name === $this->name
        && (string) $order->phone === $this->phone;

    if (! $sameItems) {
        session()->forget($this->pendingOrderSessionKey);

        return null;
    }

    if (! $samePricing || ! $sameDestination) {
        // Pastikan transaksi lama tidak bisa dibayar sebelum diganti.
        try {
            app(MidtransService::class)->cancelTransaction($order);
        } catch (\Exception $e) {
            throw new \Exception("Pesanan {$order->order_code} mungkin sudah dibayar. Cek di Pesanan Saya sebelum checkout lagi.");
        }

        app(CheckoutService::class)->releaseReservation($order, Order::STATUS_CANCELLED, 'failed');
        session()->forget($this->pendingOrderSessionKey);

        return null;
    }

    return $order;
}

// Tanda tangan item cart/Buy Now saat ini: "variantId:qty" terurut.
protected function cartSignature(): array
{
    $cartService = app(CartService::class);

    $items = $this->isBuyNow
        ? ($cartService->getBuyNowItem() ? collect([$cartService->getBuyNowItem()]) : collect())
        : $cartService->getItems();

    return collect($items)
        ->map(function ($item) {
            $isDb = Auth::check() && !is_array($item);
            $variantId = $isDb ? $item->product_variant_id : $item['variant_id'];
            $qty = $isDb ? $item->quantity : $item['quantity'];

            return "{$variantId}:{$qty}";
        })
        ->sort()
        ->values()
        ->all();
}

// Tanda tangan item yang sudah tersimpan di sebuah Order.
protected function orderSignature(Order $order): array
{
    return $order->orderDetails
        ->map(fn ($detail) => "{$detail->product_variant_id}:{$detail->quantity}")
        ->sort()
        ->values()
        ->all();
}

    // Batas pesanan pending aktif per pengguna, supaya stok tidak bisa ditahan terus-menerus.
    protected function hasTooManyPendingOrders(int $limit = 5): bool
    {
        return Order::where('user_id', Auth::id())
            ->where('status', Order::STATUS_PENDING)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->count() >= $limit;
    }

    protected function createOrder(int $verifiedDiscount)
    {
        return app(CheckoutService::class)->createOrder(
            customerData: [
                'name' => $this->name,
                'phone' => $this->phone,
                'email' => $this->email,
                'address' => $this->address,
                'city' => $this->regencyName ?: $this->cityName,
                'post_code' => $this->postCode,
                'destination_area_id' => $this->cityId,
                'destination_latitude' => $this->destinationLat,
                'destination_longitude' => $this->destinationLng,
                'courier' => $this->courier,
                'shipping_service' => $this->selectedService,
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
            'provinces' => $this->provinces(),
            'couriers' => $this->availableCouriers(),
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