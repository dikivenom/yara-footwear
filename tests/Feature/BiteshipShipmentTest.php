<?php

use Aliziodev\Biteship\Contracts\BiteshipClientInterface;
use Aliziodev\Biteship\DTOs\Webhook\OrderStatusPayload;
use Aliziodev\Biteship\DTOs\Webhook\OrderWaybillPayload;
use Aliziodev\Biteship\Enums\OrderStatus;
use Aliziodev\Biteship\Events\OrderStatusUpdated;
use Aliziodev\Biteship\Events\OrderWaybillUpdated;
use Aliziodev\Biteship\Http\MockBiteshipClient;
use App\Jobs\CreateBiteshipShipment;
use App\Listeners\Biteship\StoreWaybillNumber;
use App\Listeners\Biteship\SyncShipmentStatus;
use App\Models\Category;
use App\Models\Color;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->bind(BiteshipClientInterface::class, MockBiteshipClient::class);

    config([
        'biteship.default_origin' => [
            'area_id' => 'IDNP9IDNC74IDND6715IDZ16128',
            'contact_name' => 'Yara Footwear',
            'contact_phone' => '083806337900',
            'address' => 'Jl. Selang No.14 Babakan Bogor Tengah',
        ],
    ]);
});

function createPaidOrder(array $overrides = []): Order
{
    $user = User::factory()->create();

    $category = Category::create([
        'name' => 'Sandal',
        'slug' => 'sandal-' . uniqid(),
        'icon' => 'sandal.png',
    ]);

    $product = Product::create([
        'category_id' => $category->id,
        'name' => 'Sandal Yara Classic',
        'slug' => 'sandal-yara-' . uniqid(),
        'description' => 'Sandal nyaman untuk sehari-hari',
        'thumbnail' => 'thumb.jpg',
        'price' => 150000,
    ]);

    $color = Color::create([
        'name' => 'Cream',
        'hex_code' => '#F5F5DC',
    ]);

    $size = Size::create([
        'size' => '38',
    ]);

    $variant = ProductVariant::create([
        'product_id' => $product->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'stock' => 10,
    ]);

    $order = Order::create(array_merge([
        'user_id' => $user->id,
        'order_code' => Order::generateOrderCode(),
        'name' => 'Budi Santoso',
        'phone' => '081234567890',
        'email' => 'budi@example.com',
        'address' => 'Jl. Merdeka No. 10',
        'city' => 'Bogor Tengah',
        'post_code' => '16121',
        'destination_area_id' => 'IDNP9IDNC74IDND6715IDZ16121',
        'courier' => 'jne',
        'shipping_service' => 'reg',
        'subtotal' => 150000,
        'delivery_fee' => 10000,
        'discount' => 0,
        'grand_total' => 160000,
        'status' => Order::STATUS_PAID,
        'payment_status' => 'paid',
        'paid_at' => now(),
    ], $overrides));

    OrderDetail::create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'price' => 150000,
        'quantity' => 1,
        'subtotal' => 150000,
    ]);

    return $order;
}

it('creates biteship shipment and saves waybill after payment', function () {
    $order = createPaidOrder();

    (new CreateBiteshipShipment($order))->handle();

    $order->refresh();

    expect($order->biteshipOrder)->not->toBeNull()
        ->and($order->biteshipOrder->biteship_order_id)->not->toBeEmpty()
        ->and($order->shipping_status)->not->toBeNull();

    if ($order->biteshipOrder->waybill_id) {
        expect($order->tracking_number)->toBe($order->biteshipOrder->waybill_id)
            ->and($order->status)->toBe(Order::STATUS_PROCESSING);
    }
});

it('skips shipment creation if order is unpaid or already has biteship order', function () {
    $unpaidOrder = createPaidOrder([
        'status' => Order::STATUS_PENDING,
        'payment_status' => 'pending',
        'paid_at' => null,
    ]);

    (new CreateBiteshipShipment($unpaidOrder))->handle();
    expect($unpaidOrder->fresh()->biteshipOrder)->toBeNull();

    $paidOrder = createPaidOrder();
    (new CreateBiteshipShipment($paidOrder))->handle();
    $firstBiteshipId = $paidOrder->fresh()->biteshipOrder->biteship_order_id;

    // Jalankan ulang — harus idempoten (tidak membuat order Biteship baru)
    (new CreateBiteshipShipment($paidOrder->fresh()))->handle();
    expect($paidOrder->fresh()->biteshipOrder->biteship_order_id)->toBe($firstBiteshipId);
});

it('stores waybill number and advances order status on OrderWaybillUpdated', function () {
    $order = createPaidOrder();
    (new CreateBiteshipShipment($order))->handle();
    $order->refresh();

    $order->update(['status' => Order::STATUS_PAID, 'tracking_number' => null]);

    $payload = new OrderWaybillPayload(
        order_id: $order->biteshipOrder->biteship_order_id,
        waybill_id: 'JNE1234567890',
        courier_tracking_id: 'TRK-001',
        raw: [],
    );

    (new StoreWaybillNumber)->handle(new OrderWaybillUpdated($payload));

    $order->refresh();
    expect($order->tracking_number)->toBe('JNE1234567890')
        ->and($order->status)->toBe(Order::STATUS_PROCESSING);
});

it('syncs shipment status forward on OrderStatusUpdated', function () {
    $order = createPaidOrder();
    (new CreateBiteshipShipment($order))->handle();
    $order->refresh();

    $biteshipOrderId = $order->biteshipOrder->biteship_order_id;

    // Status picking_up / dropping_off -> order menjadi shipped
    $inTransitPayload = new OrderStatusPayload(
        order_id: $biteshipOrderId,
        status: OrderStatus::DroppingOff,
        waybill_id: 'JNE999888777',
        courier_tracking_id: null,
        raw: [],
    );
    (new SyncShipmentStatus)->handle(new OrderStatusUpdated($inTransitPayload));

    $order->refresh();
    expect($order->status)->toBe(Order::STATUS_SHIPPED)
        ->and($order->shipping_status)->toBe('dropping_off')
        ->and($order->tracking_number)->toBe('JNE999888777')
        ->and($order->biteshipOrder->biteship_status)->toBe('dropping_off');

    // Status delivered -> order menjadi completed
    $deliveredPayload = new OrderStatusPayload(
        order_id: $biteshipOrderId,
        status: OrderStatus::Delivered,
        waybill_id: 'JNE999888777',
        courier_tracking_id: null,
        raw: [],
    );
    (new SyncShipmentStatus)->handle(new OrderStatusUpdated($deliveredPayload));

    $order->refresh();
    expect($order->status)->toBe(Order::STATUS_COMPLETED)
        ->and($order->shipping_status)->toBe('delivered');
});

it('tidak membuat order Biteship untuk pesanan yang sudah dibatalkan', function () {
    $order = createPaidOrder(['status' => Order::STATUS_CANCELLED]);

    (new CreateBiteshipShipment($order))->handle();

    expect($order->fresh()->biteshipOrder)->toBeNull();
});