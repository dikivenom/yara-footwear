---
name: biteship
description: Aturan integrasi Biteship (ongkir, area, order pengiriman, resi, tracking, webhook) di projek Laravel Yara Footwear memakai package aliziodev/laravel-biteship. Gunakan setiap kali mengubah checkout, pengiriman, order, tracking, webhook Biteship, atau konfigurasi kurir.
---

# Biteship — Yara Footwear

Projek: e-commerce sendal wanita, Laravel 13 + Livewire 3, PHP 8.5, PostgreSQL, Redis, Docker.
Pembayaran: Midtrans. Pengiriman: Biteship via package `aliziodev/laravel-biteship`.

Sumber kebenaran API package adalah `biteship.intructions.md` (README package).
**Jangan menebak method, DTO, atau field yang tidak ada di sana.** Kalau butuh field
yang tidak terdokumentasi, baca dengan `data_get()` atau dari `->raw`, jangan akses
properti langsung.

## Aturan umum

- Semua akses API lewat Facade `Aliziodev\Biteship\Facades\Biteship::`.
- Jangan memanggil HTTP Biteship langsung (Guzzle/Http). Jangan pakai RajaOngkir/Komerce lagi.
- Origin selalu `->defaultOrigin()` (dari `BITESHIP_ORIGIN_*`). Jangan hardcode alamat toko.
- Semua panggilan API Biteship di UI wajib dibungkus `try/catch`
  (`Aliziodev\Biteship\Exceptions\ApiException`, lalu `\Throwable`) dan menampilkan pesan
  ramah via `addError()`. Halaman tidak boleh 500 karena error Biteship.
- Panggilan API Biteship **tidak boleh** berada di dalam `DB::transaction` / `lockForUpdate`.
  Gunakan Job dengan `->afterCommit()`.
- Komentar dan pesan ke pengguna dalam Bahasa Indonesia.

## Kurir

- Kurir yang boleh dipakai hanya yang ada di `BITESHIP_COURIER_FILTER` (saat ini `jne,jnt`).
  Baca lewat `config('biteship.default_courier.filter')`, jangan hardcode di PHP.
- Paket Biteship akun ini dibatasi 3 kurir terpasang. SiCepat terpasang tetapi selalu
  mengembalikan "No courier available" — jangan diaktifkan kembali tanpa tes tinker.
- Menambah kurir: pasang di dashboard Biteship → tambah ke `BITESHIP_COURIER_FILTER` →
  tambah logo di array kurir `resources/views/livewire/checkout.blade.php`
  (`img/logo-<kurir>.png`).

## Area tujuan (Maps)

- Area dicari dengan `Biteship::maps()->areas($query)`; hasilnya array dengan
  `id`, `name`, `postal_code`.
- `id` area berupa **string** (mis. `IDNP9IDNC74IDND6715IDZ16128`). Simpan di kolom
  `orders.destination_area_id` (`string(100)`), bukan integer.
- `name` area sudah mengandung kode pos. Untuk tampilan alamat gunakan accessor
  `$order->full_address`, jangan menggabungkan `city` + `post_code` manual.
- Checkout memakai **satu** kolom pencarian (`areaQuery`) → daftar hasil → kartu area
  terpilih dengan tombol "Ubah". Area hanya ditetapkan lewat
  `applyDestinationArea()` dan dihapus lewat `clearDestinationArea()`.
- Tombol hasil pencarian wajib `x-on:mousedown.prevent` agar klik tidak hilang karena blur.
  Jangan pakai `wire:loading.attr="disabled"` di tombol hasil pencarian.
- `wire:target` memakai **nama properti** (`areaQuery`, `courier`), bukan nama hook `updatedX`.

## Ongkir (Rates)

Pola yang dipakai di `App\Livewire\Checkout::calculateShipping()`:

```php
$request = (new RateRequest)
    ->defaultOrigin()
    ->destinationAreaId($this->cityId)
    ->destinationContact($name, $phone)
    ->destinationAddress($address)
    ->couriers([$this->courier]);

foreach ($this->shippingItems() as $item) {
    $request->addItem($item);
}

$response = Biteship::rates()->check($request);
```

- Item ongkir dibangun dari isi keranjang/Buy Now nyata (`shippingItems()`), bukan hardcode.
- Berat/dimensi default per pasang sendal: 500 g, 30×20×10 cm. Nilai ini **harus sama**
  di `Checkout::shippingItems()` dan `App\Jobs\CreateBiteshipShipment`.
- Field rate dibaca aman: `data_get($rate, 'courier_service_code')`, `'courier_service_name'`,
  `'duration'`, `'price'`.
- Harga ongkir yang dibayar diverifikasi ulang terhadap `$shippingCosts` server-side
  (`verifyShipping()`), jangan percaya nilai dari client.

## Order pengiriman

- Order Biteship dibuat **setelah pembayaran Midtrans sukses**, di
  `App\Jobs\CreateBiteshipShipment` (ShouldQueue, ShouldBeUnique, 5 tries + backoff).
- Dispatch dari `MidtransService::updateOrderStatus()`:
  `CreateBiteshipShipment::dispatch($order)->afterCommit();`
- Job memakai `OrderRequest` dengan `->defaultOrigin()`, `->destinationAreaId($order->destination_area_id)`,
  `->courier($order->courier, $order->shipping_service)`, `->referenceId($order->order_code)`.
- Simpan hasil dengan `$order->createBiteshipOrder($response)` (trait `HasBiteship`,
  tabel `biteship_orders`). Cek `$order->biteshipOrder` dulu agar idempoten.
- `ValidationException` (422) dari package → `$this->fail($e)`, jangan di-retry.

## Webhook & status

- Route `POST /biteship/webhook` didaftarkan package. Middleware diatur di
  `config/biteship.php` → `webhook.middleware`:
  `['api', \App\Http\Middleware\AcknowledgeBiteshipInstallation::class]`.
- `AcknowledgeBiteshipInstallation` membalas 200 untuk request tanpa field `event`
  (ping instalasi dari dashboard). Jangan dihapus.
- Signature: `BITESHIP_WEBHOOK_SIGNATURE_KEY` / `_SECRET` harus sama persis dengan dashboard.
- Listener (auto-discovered, **jangan** didaftarkan ulang dengan `Event::listen`):
  - `App\Listeners\Biteship\StoreWaybillNumber` — `OrderWaybillUpdated` → isi
    `tracking_number`, status `paid` → `processing`.
  - `App\Listeners\Biteship\SyncShipmentStatus` — `OrderStatusUpdated` → isi
    `shipping_status`, `biteship_orders.biteship_status`, majukan status order
    (`isInTransit()` → `shipped`, `isSuccess()` → `completed`). Status hanya bergerak maju.
- Cari order dari webhook dengan scope `Order::whereBiteshipOrderId($id)`.

## Status order toko

`pending` → `paid` → `processing` → `shipped` → `completed`, atau `expired` / `cancelled`.
Konstanta ada di `App\Models\Order::STATUS_*`. Jangan pakai string literal di kode baru.

## Tracking

`App\Livewire\OrderTracking` memakai
`Biteship::tracking()->trackByWaybill($order->tracking_number, $order->courier)`,
dengan rate limit dan `try/catch`.

## Lingkungan Docker (development)

- `docker-compose.override.yml` me-mount seluruh project, jadi perubahan PHP/Blade langsung aktif.
- Ubah `.env` / `config/*` → `docker compose exec app php artisan config:clear`.
- Asset Tailwind → `docker run --rm -u $(id -u):$(id -g) -v "$PWD":/app -w /app node:22 sh -c "npm ci && npm run build"`.
- Queue worker: service `queue` (`queue:listen`). Lihat log: `docker compose logs -f queue`.
- Tunnel webhook: ngrok `https://echo-importer-maternity.ngrok-free.dev`, inspector `http://localhost:4040`.

## Cara menguji perubahan Biteship

1. Tes API langsung lewat tinker sebelum mengubah UI, misalnya cek rates per kurir
   dengan `Biteship::rates()->fresh()->check(...)`.
2. Untuk unit/feature test, bind `MockBiteshipClient` ke
   `Aliziodev\Biteship\Contracts\BiteshipClientInterface` (lihat README).
3. Alur end-to-end: checkout → bayar sandbox Midtrans → `CreateBiteshipShipment DONE` di log
   queue → order muncul di dashboard Biteship → ubah status di dashboard (Mode Testing) →
   webhook 200 di inspector ngrok → `orders.tracking_number` & `status` berubah.

   - Middleware `NormalizeBiteshipStatus` menerjemahkan `in_transit` → `dropping_off` dan
  mengabaikan (200) status yang tidak dikenal. Jangan dihapus: enum OrderStatus package
  tidak memuat `in_transit` dan akan membuat webhook 500.