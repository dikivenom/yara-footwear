<?php

/**
 * Test alamat tujuan di halaman checkout: provinsi, kode pos, saran kecamatan,
 * pemilihan area Biteship, draft, dan data yang masuk ke pesanan.
 *
 * Lokasi: tests/Feature/CheckoutAddressTest.php
 * Jalankan: docker compose exec app php artisan test --filter=CheckoutAddressTest
 *
 * Pencarian area Biteship TIDAK memanggil API: hasilnya ditanam ke cache dengan
 * kunci yang sama dengan Checkout::fetchAreas() (butuh CACHE_STORE=array saat test).
 */

use Aliziodev\Biteship\Contracts\BiteshipClientInterface;
use Aliziodev\Biteship\Http\MockBiteshipClient;
use App\Livewire\Checkout;
use App\Models\Order;
use App\Models\User;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Ongkir memakai mock Biteship; test ini hanya memeriksa logika alamat.
    $this->app->bind(BiteshipClientInterface::class, MockBiteshipClient::class);

    config([
        'biteship.default_origin' => [
            'area_id' => 'IDNP9IDNC74IDND6715IDZ16128',
            'contact_name' => 'Yara Footwear',
            'contact_phone' => '083806337900',
            'address' => 'Jl. Selang No.14 Babakan Bogor Tengah',
        ],
    ]);

    // Keranjang kosong: cukup untuk merender halaman.
    $cart = Mockery::mock(CartService::class);
    $cart->shouldReceive('getCheckoutMode')->andReturn('cart');
    $cart->shouldReceive('getBuyNowItem')->andReturn(null);
    $cart->shouldReceive('getItems')->andReturn(collect());
    $cart->shouldReceive('getSubtotal')->andReturn(0);
    $this->app->instance(CartService::class, $cart);

    Cache::flush();

    $this->actingAs(User::factory()->create());
});

// ---------------------------------------------------------------------------
// Helper
// ---------------------------------------------------------------------------

/** Tanam hasil pencarian Biteship untuk satu kata kunci. */
function seedAreas(string $query, array $areas): void
{
    Cache::put('biteship:areas:' . md5(mb_strtolower($query)), $areas, now()->addMinutes(10));
}

/** Area Biteship dengan bentuk yang dibaca Checkout. */
function areaFixture(string $id, string $district, string $regency, string $province, string $postal): array
{
    return [
        'id' => $id,
        'name' => "{$district}, {$regency}, {$province}. {$postal}",
        'postal_code' => $postal,
        'administrative_division_level_1_name' => $province,
        'administrative_division_level_2_name' => $regency,
        'administrative_division_level_3_name' => $district,
    ];
}

/** Panggil method protected milik komponen. */
function callProtected(object $object, string $method, mixed ...$args): mixed
{
    return (new ReflectionMethod($object, $method))->invoke($object, ...$args);
}

function checkoutInstance(): Checkout
{
    return Livewire::test(Checkout::class)->instance();
}

/** Alur lengkap: pilih provinsi, ketik kode pos, satu kecamatan otomatis terpilih. */
function checkoutWithBogorTengah(): Testable
{
    seedAreas('16121', [areaFixture('A', 'Bogor Tengah', 'Kota Bogor', 'Jawa Barat', '16121')]);

    return Livewire::test(Checkout::class)
        ->set('provinceName', 'Jawa Barat')
        ->set('postalQuery', '16121');
}

// ---------------------------------------------------------------------------
// Tampilan & daftar provinsi
// ---------------------------------------------------------------------------

it('menampilkan daftar provinsi dan mengunci kode pos sampai provinsi dipilih', function () {
    Livewire::test(Checkout::class)
        ->assertSee('Pilih Provinsi')
        ->assertSee('Jawa Barat')
        ->assertSeeHtml('placeholder="Pilih provinsi dulu"')
        ->set('provinceName', 'Jawa Barat')
        ->assertSeeHtml('placeholder="5 digit kode pos"');
});

it('menyediakan 38 provinsi yang unik', function () {
    $provinces = callProtected(checkoutInstance(), 'provinces');

    expect($provinces)->toHaveCount(38)
        ->and(array_unique($provinces))->toHaveCount(38)
        ->and($provinces)->toContain('DKI Jakarta', 'Jawa Barat', 'DI Yogyakarta', 'Papua Pegunungan');
});

// ---------------------------------------------------------------------------
// Pencocokan nama provinsi
// ---------------------------------------------------------------------------

it('mengenali nama provinsi yang sama walau penulisannya berbeda', function (string $a, string $b) {
    expect(callProtected(checkoutInstance(), 'sameProvince', $a, $b))->toBeTrue();
})->with([
    'DKI Jakarta dan nama resmi'    => ['DKI Jakarta', 'Daerah Khusus Ibukota Jakarta'],
    'DKI Jakarta dan Jakarta'       => ['DKI Jakarta', 'Jakarta'],
    'DI Yogyakarta dan nama resmi'  => ['DI Yogyakarta', 'Daerah Istimewa Yogyakarta'],
    'huruf besar-kecil'             => ['Jawa Barat', 'jawa barat'],
    'awalan "Provinsi"'             => ['Jawa Barat', 'Provinsi Jawa Barat'],
    'Bangka Belitung'               => ['Kepulauan Bangka Belitung', 'Bangka Belitung'],
    'Aceh'                          => ['Aceh', 'Nanggroe Aceh Darussalam'],
]);

it('membedakan provinsi yang jelas berbeda atau kosong', function (string $a, string $b) {
    expect(callProtected(checkoutInstance(), 'sameProvince', $a, $b))->toBeFalse();
})->with([
    'Jawa Barat dan Jawa Timur' => ['Jawa Barat', 'Jawa Timur'],
    'Jakarta dan Jawa Barat'    => ['DKI Jakarta', 'Jawa Barat'],
    'nama pertama kosong'       => ['', 'Jawa Barat'],
    'nama kedua kosong'         => ['Jawa Barat', ''],
]);

// GAGAL sampai sameProvince() diperbaiki: pencocokan "mengandung" membuat provinsi
// yang namanya memuat provinsi lain dianggap sama.
it('tidak menyamakan provinsi yang namanya memuat provinsi lain', function (string $a, string $b) {
    expect(callProtected(checkoutInstance(), 'sameProvince', $a, $b))->toBeFalse();
})->with([
    'Riau dan Kepulauan Riau'         => ['Riau', 'Kepulauan Riau'],
    'Papua dan Papua Barat'           => ['Papua', 'Papua Barat'],
    'Papua Barat dan Papua Barat Daya' => ['Papua Barat', 'Papua Barat Daya'],
    'Maluku dan Maluku Utara'         => ['Maluku', 'Maluku Utara'],
]);

// ---------------------------------------------------------------------------
// Provinsi + kode pos
// ---------------------------------------------------------------------------

it('mengisi area otomatis kalau kode pos hanya punya satu kecamatan di provinsi itu', function () {
    checkoutWithBogorTengah()
        ->assertSet('cityId', 'A')
        ->assertSet('postCode', '16121')
        ->assertSet('districtName', 'Bogor Tengah')
        ->assertSet('regencyName', 'Kota Bogor')
        ->assertSet('areaResults', [])
        ->assertHasNoErrors(['provinceName', 'postalQuery', 'districtName', 'cityId']);
});

it('menampilkan pilihan kecamatan kalau satu kode pos mencakup beberapa kecamatan', function () {
    seedAreas('16121', [
        areaFixture('UTARA', 'Bogor Utara', 'Kota Bogor', 'Jawa Barat', '16121'),
        areaFixture('TENGAH', 'Bogor Tengah', 'Kota Bogor', 'Jawa Barat', '16121'),
    ]);

    $component = Livewire::test(Checkout::class)
        ->set('provinceName', 'Jawa Barat')
        ->set('postalQuery', '16121')
        ->assertSet('cityId', '')
        ->assertSet('regencyName', 'Kota Bogor')
        ->assertSee('Bogor Utara')
        ->assertSee('Bogor Tengah');

    expect($component->get('areaResults'))->toHaveCount(2);

    $component->call('selectArea', 'TENGAH')
        ->assertSet('cityId', 'TENGAH')
        ->assertSet('districtName', 'Bogor Tengah')
        ->assertSet('postCode', '16121')
        ->assertSet('areaResults', []);
});

it('menolak kode pos yang tidak ada di provinsi yang dipilih', function () {
    seedAreas('16121', [areaFixture('X', 'Gambir', 'Jakarta Pusat', 'DKI Jakarta', '16121')]);

    Livewire::test(Checkout::class)
        ->set('provinceName', 'Jawa Barat')
        ->set('postalQuery', '16121')
        ->assertHasErrors(['postalQuery'])
        ->assertSet('cityId', '');
});

it('menolak nama provinsi yang tidak ada di daftar', function () {
    Livewire::test(Checkout::class)
        ->set('provinceName', 'Atlantis')
        ->set('postalQuery', '16121')
        ->assertHasErrors(['provinceName'])
        ->assertSet('cityId', '');
});

it('hanya mengambil angka dari kode pos yang diketik', function () {
    seedAreas('16121', [areaFixture('A', 'Bogor Tengah', 'Kota Bogor', 'Jawa Barat', '16121')]);

    Livewire::test(Checkout::class)
        ->set('provinceName', 'Jawa Barat')
        ->set('postalQuery', '16-12 1x')
        ->assertSet('postalQuery', '16121')
        ->assertSet('cityId', 'A');
});

it('belum mencari area sebelum kode pos lengkap 5 digit', function () {
    Livewire::test(Checkout::class)
        ->set('provinceName', 'Jawa Barat')
        ->set('postalQuery', '161')
        ->assertSet('cityId', '')
        ->assertHasNoErrors(['postalQuery']);
});

it('melepas area lama dan ongkir saat kode pos diganti', function () {
    checkoutWithBogorTengah();

    seedAreas('16122', []);

    Livewire::test(Checkout::class)
        ->set('provinceName', 'Jawa Barat')
        ->set('postalQuery', '16121')
        ->set('postalQuery', '16122')
        ->assertSet('cityId', '')
        ->assertSet('postCode', '')
        ->assertSet('districtName', '')
        ->assertSet('shippingCosts', [])
        ->assertHasErrors(['postalQuery']);
});

it('mencari ulang dan melepas area lama saat provinsi diganti', function () {
    checkoutWithBogorTengah()
        ->assertSet('cityId', 'A')
        ->set('provinceName', 'DKI Jakarta')
        ->assertSet('cityId', '')
        ->assertHasErrors(['postalQuery']);
});

// ---------------------------------------------------------------------------
// Pencarian kecamatan lewat teks
// ---------------------------------------------------------------------------

it('menyaring saran kecamatan sesuai provinsi yang dipilih', function () {
    seedAreas('Bogor Tengah', [
        areaFixture('A', 'Bogor Tengah', 'Kota Bogor', 'Jawa Barat', '16121'),
        areaFixture('B', 'Bogor Tengah Lain', 'Kabupaten Madiun', 'Jawa Timur', '63151'),
    ]);

    $results = Livewire::test(Checkout::class)
        ->set('provinceName', 'Jawa Barat')
        ->set('districtName', 'Bogor Tengah')
        ->get('areaResults');

    expect($results)->toHaveCount(1)
        ->and($results[0]['id'])->toBe('A');
});

it('menyaring saran kecamatan lagi saat nama kota diisi', function () {
    seedAreas('Sukaraja', [
        areaFixture('BOGOR', 'Sukaraja', 'Kabupaten Bogor', 'Jawa Barat', '16710'),
        areaFixture('SUKABUMI', 'Sukaraja', 'Kabupaten Sukabumi', 'Jawa Barat', '43192'),
    ]);

    $component = Livewire::test(Checkout::class)
        ->set('provinceName', 'Jawa Barat')
        ->set('districtName', 'Sukaraja');

    expect($component->get('areaResults'))->toHaveCount(2);

    $component->set('regencyName', 'bogor');

    expect($component->get('areaResults'))->toHaveCount(1)
        ->and($component->get('areaResults')[0]['id'])->toBe('BOGOR');
});

it('tidak mencari saran kalau teks kurang dari 3 huruf atau provinsi belum dipilih', function () {
    seedAreas('Bogor Tengah', [areaFixture('A', 'Bogor Tengah', 'Kota Bogor', 'Jawa Barat', '16121')]);

    Livewire::test(Checkout::class)
        ->set('districtName', 'Bogor Tengah')           // provinsi belum dipilih
        ->assertSet('areaResults', [])
        ->set('provinceName', 'Jawa Barat')
        ->set('districtName', 'Bo')                       // terlalu pendek
        ->assertSet('areaResults', []);
});

it('melepas area terpilih saat kecamatan diketik ulang', function () {
    checkoutWithBogorTengah()
        ->assertSet('cityId', 'A')
        ->set('districtName', 'Bogor')
        ->assertSet('cityId', '')
        ->assertSet('postCode', '')
        ->assertSet('districtName', 'Bogor');
});

it('membatasi pencarian saran kecamatan', function () {
    $key = 'search-area:' . auth()->id();

    foreach (range(1, 30) as $ignored) {
        RateLimiter::hit($key, 60);
    }

    Livewire::test(Checkout::class)
        ->set('provinceName', 'Jawa Barat')
        ->set('districtName', 'Bogor Tengah')
        ->assertHasErrors(['districtName']);
});

// ---------------------------------------------------------------------------
// Pemilihan area (keamanan)
// ---------------------------------------------------------------------------

it('mengabaikan id area yang tidak ada di daftar saran', function () {
    seedAreas('16121', [
        areaFixture('UTARA', 'Bogor Utara', 'Kota Bogor', 'Jawa Barat', '16121'),
        areaFixture('TENGAH', 'Bogor Tengah', 'Kota Bogor', 'Jawa Barat', '16121'),
    ]);

    Livewire::test(Checkout::class)
        ->set('provinceName', 'Jawa Barat')
        ->set('postalQuery', '16121')
        ->call('selectArea', 'TIDAK-ADA')
        ->assertSet('cityId', '');
});

// GAGAL sampai selectArea() tidak lagi menerima parameter $pool: klien bisa mengirim
// daftar area palsu dan menetapkan area_id sesukanya.
it('mengabaikan daftar area yang dikirim dari browser', function () {
    Livewire::test(Checkout::class)
        ->set('provinceName', 'Jawa Barat')
        ->call('selectArea', 'PALSU', [areaFixture('PALSU', 'Gambir', 'Jakarta Pusat', 'DKI Jakarta', '10110')])
        ->assertSet('cityId', '');
});

// ---------------------------------------------------------------------------
// Draft (tidak hilang saat halaman dimuat ulang)
// ---------------------------------------------------------------------------

it('memulihkan alamat dari draft setelah halaman dimuat ulang', function () {
    checkoutWithBogorTengah();

    Livewire::test(Checkout::class)
        ->assertSet('provinceName', 'Jawa Barat')
        ->assertSet('regencyName', 'Kota Bogor')
        ->assertSet('districtName', 'Bogor Tengah')
        ->assertSet('cityId', 'A')
        ->assertSet('postCode', '16121');
});

// GAGAL sampai 'postalQuery' ikut disimpan dan dipulihkan: setelah refresh kolom
// Kode Pos kosong padahal area sudah terpilih.
it('memulihkan kode pos yang sudah diketik', function () {
    checkoutWithBogorTengah();

    Livewire::test(Checkout::class)->assertSet('postalQuery', '16121');
});

// ---------------------------------------------------------------------------
// Data yang masuk ke pesanan
// ---------------------------------------------------------------------------

/** Jalankan Checkout::createOrder() dan kembalikan data pelanggan yang dikirim ke CheckoutService. */
function customerDataSentToOrder(array $state): array
{
    $captured = [];

    $service = Mockery::mock(CheckoutService::class);
    $service->shouldReceive('createOrder')->once()->andReturnUsing(
        function (array $customerData) use (&$captured) {
            $captured = $customerData;

            return new Order();
        }
    );
    app()->instance(CheckoutService::class, $service);

    $component = checkoutInstance();

    foreach ($state + ['selectedShipping' => 10000, 'selectedService' => 'reg', 'courier' => 'jne'] as $property => $value) {
        $component->{$property} = $value;
    }

    callProtected($component, 'createOrder', 0);

    return $captured;
}

it('menyimpan area Biteship, kode pos, dan nama kota ke pesanan', function () {
    $data = customerDataSentToOrder([
        'cityId' => 'AREA-1',
        'cityName' => 'Bogor Tengah - Kota, Bogor, Jawa Barat. 16121',
        'regencyName' => 'Kota Bogor',
        'postCode' => '16121',
    ]);

    expect($data)->toMatchArray([
        'destination_area_id' => 'AREA-1',
        'post_code' => '16121',
        'city' => 'Kota Bogor',
        'courier' => 'jne',
        'shipping_service' => 'reg',
    ]);
});

it('memakai nama area Biteship sebagai kota kalau nama kota kosong', function () {
    $data = customerDataSentToOrder([
        'cityId' => 'AREA-1',
        'cityName' => 'Bogor Tengah - Kota, Bogor, Jawa Barat. 16121',
        'regencyName' => '',
        'postCode' => '16121',
    ]);

    expect($data['city'])->toBe('Bogor Tengah - Kota, Bogor, Jawa Barat. 16121');
});