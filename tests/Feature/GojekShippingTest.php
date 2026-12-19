<?php

use Aliziodev\Biteship\Contracts\BiteshipClientInterface;
use Aliziodev\Biteship\Http\MockBiteshipClient;
use App\Jobs\CreateBiteshipShipment;
use App\Livewire\Checkout;
use App\Models\Category;
use App\Models\Color;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'biteship.default_origin' => [
            'area_id' => 'IDNP9IDNC74IDND6715IDZ16128',
            'latitude' => -6.5971,
            'longitude' => 106.8060,
            'contact_name' => 'Yara Footwear',
            'contact_phone' => '083806337900',
            'address' => 'Jl. Selang No.14 Babakan Bogor Tengah',
        ],
        'biteship.default_courier.filter' => 'jne,jnt,gojek',
    ]);

    $cart = Mockery::mock(CartService::class);
    $cart->shouldReceive('getCheckoutMode')->andReturn('cart');
    $cart->shouldReceive('getBuyNowItem')->andReturn(null);
    $cart->shouldReceive('getItems')->andReturn(collect([
        [
            'variant_id' => 1,
            'product_name' => 'Hana Mules',
            'price' => 175000,
            'sale_price' => null,
            'is_sale' => false,
            'quantity' => 1,
            'color' => 'Cream',
            'size' => '38',
            'thumbnail' => 'thumb.jpg',
        ],
    ]));
    $cart->shouldReceive('getSubtotal')->andReturn(175000);
    $this->app->instance(CartService::class, $cart);

    Cache::flush();
    $this->actingAs(User::factory()->create());
});

function seedGojekArea(string $postal, string $areaId, string $district, string $regency, string $province): void
{
    Cache::put('biteship:areas:' . md5(mb_strtolower($postal)), [[
        'id' => $areaId,
        'name' => "{$district}, {$regency}, {$province}. {$postal}",
        'postal_code' => $postal,
        'administrative_division_level_1_name' => $province,
        'administrative_division_level_2_name' => $regency,
        'administrative_division_level_3_name' => $district,
    ]], now()->addMinutes(10));
}

it('meminta titik lokasi saat memilih gojek tanpa koordinat', function () {
    $this->app->bind(BiteshipClientInterface::class, MockBiteshipClient::class);
    seedGojekArea('16153', 'ID_BOGOR_UTARA', 'Bogor Utara', 'Kota Bogor', 'Jawa Barat');

    Livewire::test(Checkout::class)
        ->set('provinceName', 'Jawa Barat')
        ->set('postalQuery', '16153')
        ->set('courier', 'gojek')
        ->assertHasErrors('selectedShipping')
        ->assertSet('shippingCosts', []);
});

it('menghitung ongkir gojek instant dan same_day dengan koordinat dari berbagai kota', function (
    string $province,
    string $postal,
    string $areaId,
    string $district,
    string $regency,
    float $lat,
    float $lng,
) {
    $capturedPayloads = [];

    $client = new class($capturedPayloads) extends MockBiteshipClient {
        public function __construct(public array &$captured) {}

        public function post(string $uri, array $data = []): array
        {
            if (str_contains($uri, 'rates')) {
                $this->captured[] = $data;

                return [
                    'success' => true,
                    'pricing' => [
                        [
                            'courier_name' => 'Gojek',
                            'courier_code' => 'gojek',
                            'courier_service_name' => 'Instant',
                            'courier_service_code' => 'instant',
                            'duration' => '1 - 2 hours',
                            'price' => 25000,
                        ],
                        [
                            'courier_name' => 'Gojek',
                            'courier_code' => 'gojek',
                            'courier_service_name' => 'Same Day',
                            'courier_service_code' => 'same_day',
                            'duration' => '6 - 8 hours',
                            'price' => 15000,
                        ],
                    ],
                ];
            }

            return parent::post($uri, $data);
        }
    };

    $this->app->instance(BiteshipClientInterface::class, $client);
    seedGojekArea($postal, $areaId, $district, $regency, $province);

    $component = Livewire::test(Checkout::class)
        ->set('provinceName', $province)
        ->set('postalQuery', $postal)
        ->set('courier', 'gojek')
        ->call('setDestinationCoordinate', $lat, $lng)
        ->assertHasNoErrors('selectedShipping')
        ->assertSet('destinationLat', round($lat, 7))
        ->assertSet('destinationLng', round($lng, 7));

    $costs = $component->get('shippingCosts');
    expect($costs)->toHaveCount(2)
        ->and($costs[0]['service'])->toBe('instant')
        ->and($costs[0]['cost'])->toBe(25000)
        ->and($costs[1]['service'])->toBe('same_day')
        ->and($costs[1]['cost'])->toBe(15000);

    $lastPayload = end($capturedPayloads);
    expect($lastPayload['destination_latitude'])->toBe(round($lat, 7))
        ->and($lastPayload['destination_longitude'])->toBe(round($lng, 7))
        ->and($lastPayload['couriers'])->toBe('gojek');

    // Pilih layanan same_day
    $component->call('selectShipping', 'same_day')
        ->assertSet('selectedService', 'same_day')
        ->assertSet('selectedShipping', 15000);
})->with([
    'Bogor Utara'     => ['Jawa Barat', '16153', 'ID_BOGOR_UTARA', 'Bogor Utara', 'Kota Bogor', -6.5653, 106.8145],
    'Jakarta Selatan' => ['DKI Jakarta', '12110', 'ID_JAKSEL', 'Kebayoran Baru', 'Jakarta Selatan', -6.2442, 106.7989],
    'Depok'           => ['Jawa Barat', '16431', 'ID_DEPOK', 'Beji', 'Kota Depok', -6.3728, 106.8185],
]);

it('mengirim origin dan destination coordinate ke Biteship saat membuat order gojek', function () {
    $capturedOrderPayload = null;

    $client = new class($capturedOrderPayload) extends MockBiteshipClient {
        public function __construct(public ?array &$captured) {}

        public function post(string $uri, array $data = []): array
        {
            if (preg_match('/\/v1\/orders$/', $uri)) {
                $this->captured = $data;
            }

            return parent::post($uri, $data);
        }
    };

    $this->app->instance(BiteshipClientInterface::class, $client);

    $category = Category::create(['name' => 'Sandal', 'slug' => 'sandal-' . uniqid(), 'icon' => 'sandal.png']);
    $product = Product::create([
        'category_id' => $category->id,
        'name' => 'Hana Mules',
        'slug' => 'hana-mules-' . uniqid(),
        'description' => 'Sandal nyaman',
        'thumbnail' => 'thumb.jpg',
        'price' => 175000,
    ]);
    $color = Color::create(['name' => 'Cream', 'hex_code' => '#F5F5DC']);
    $size = Size::create(['size' => '38']);
    $variant = ProductVariant::create(['product_id' => $product->id, 'color_id' => $color->id, 'size_id' => $size->id, 'stock' => 5]);

    $order = Order::create([
        'user_id' => User::factory()->create()->id,
        'order_code' => Order::generateOrderCode(),
        'name' => 'Siti',
        'phone' => '081234567890',
        'email' => 'siti@example.com',
        'address' => 'Jl. Margonda Raya No. 10',
        'city' => 'Beji, Kota Depok',
        'post_code' => '16431',
        'destination_area_id' => 'ID_DEPOK',
        'destination_latitude' => -6.3728,
        'destination_longitude' => 106.8185,
        'courier' => 'gojek',
        'shipping_service' => 'instant',
        'subtotal' => 175000,
        'delivery_fee' => 25000,
        'discount' => 0,
        'grand_total' => 200000,
        'status' => Order::STATUS_PAID,
        'payment_status' => 'paid',
        'paid_at' => now(),
    ]);

    OrderDetail::create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'price' => 175000,
        'quantity' => 1,
        'subtotal' => 175000,
    ]);

    (new CreateBiteshipShipment($order))->handle();

    expect($capturedOrderPayload)->not->toBeNull()
        ->and($capturedOrderPayload['courier_company'])->toBe('gojek')
        ->and($capturedOrderPayload['courier_type'])->toBe('instant')
        ->and($capturedOrderPayload['origin_coordinate'])->toBe(['latitude' => -6.5971, 'longitude' => 106.806])
        ->and($capturedOrderPayload['destination_coordinate'])->toBe(['latitude' => -6.3728, 'longitude' => 106.8185]);
});
