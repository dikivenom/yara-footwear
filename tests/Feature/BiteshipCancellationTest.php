<?php

use Aliziodev\Biteship\DTOs\Order\OrderResponse;
use Aliziodev\Biteship\Facades\Biteship;
use Aliziodev\Biteship\Services\OrderService;
use App\Jobs\CancelBiteshipShipment;
use App\Models\Order;
use App\Services\OrderCancellationService;
use Illuminate\Support\Facades\Log;

/** Tiruan OrderService; cancel() wajib mengembalikan OrderResponse (dibuat tanpa constructor). */
function fakeOrderService(): OrderService
{
    $orders = Mockery::mock(OrderService::class);
    Biteship::shouldReceive('orders')->andReturn($orders);

    return $orders;
}

function fakeCancelResponse(): OrderResponse
{
    return (new ReflectionClass(OrderResponse::class))->newInstanceWithoutConstructor();
}

/** Order tanpa database; order Biteship-nya diganti objek sederhana. */
function cancelTestOrder(array $biteship = []): Order
{
    $stub = new class($biteship) {
        public ?string $biteship_order_id;
        public $picked_at;
        public string $biteship_status;
        public bool $cancelable;
        public array $updates = [];

        public function __construct(array $a)
        {
            $this->biteship_order_id = array_key_exists('id', $a) ? $a['id'] : 'bo_123';
            $this->picked_at         = $a['picked_at'] ?? null;
            $this->biteship_status   = $a['status'] ?? 'confirmed';
            $this->cancelable        = $a['cancelable'] ?? true;
        }

        public function canCancel(): bool { return $this->cancelable; }

        public function update(array $data): bool
        {
            $this->updates[] = $data;

            return true;
        }
    };

    $order = new Order;
    $order->setRelation('biteshipOrder', $stub);

    return $order;
}

it('membatalkan di Biteship dengan kode others dan teks alasan', function () {
    $orders = fakeOrderService();
    $orders->shouldReceive('cancel')->once()->with('bo_123', 'others', 'Stok habis')->andReturn(fakeCancelResponse());

    $order = cancelTestOrder();

    expect(app(OrderCancellationService::class)->cancelBiteshipIfPendingPickup($order, 'Stok habis'))->toBeTrue()
        ->and($order->biteshipOrder->updates)->toBe([['biteship_status' => 'cancelled']]);
});

it('kode alasan selain others dikirim tanpa teks bebas', function () {
    $orders = fakeOrderService();
    $orders->shouldReceive('cancel')->once()->with('bo_123', 'change_courier', null)->andReturn(fakeCancelResponse());

    expect(app(OrderCancellationService::class)
        ->cancelBiteshipIfPendingPickup(cancelTestOrder(), 'Ganti kurir', 'change_courier'))->toBeTrue();
});

it('kode alasan tidak dikenal dianggap others', function () {
    $orders = fakeOrderService();
    $orders->shouldReceive('cancel')->once()->with('bo_123', 'others', 'Alasan bebas')->andReturn(fakeCancelResponse());

    expect(app(OrderCancellationService::class)
        ->cancelBiteshipIfPendingPickup(cancelTestOrder(), 'Alasan bebas', 'Stok habis'))->toBeTrue();
});

it('memotong teks alasan menjadi maksimal 200 karakter', function () {
    $orders = fakeOrderService();
    $orders->shouldReceive('cancel')->once()
        ->withArgs(fn ($id, $code, $text) => $code === 'others' && mb_strlen($text) === 200)
        ->andReturn(fakeCancelResponse());

    app(OrderCancellationService::class)->cancelBiteshipIfPendingPickup(cancelTestOrder(), str_repeat('a', 500));
});

it('tidak memanggil Biteship kalau paket sudah dijemput atau tidak bisa dibatalkan', function () {
    Biteship::shouldReceive('orders')->never();

    $service = app(OrderCancellationService::class);

    expect($service->cancelBiteshipIfPendingPickup(cancelTestOrder(['picked_at' => now()]), 'x'))->toBeFalse()
        ->and($service->cancelBiteshipIfPendingPickup(cancelTestOrder(['cancelable' => false]), 'x'))->toBeFalse();
});

it('mengembalikan false tanpa memanggil Biteship kalau belum ada order Biteship', function () {
    Biteship::shouldReceive('orders')->never();

    expect(app(OrderCancellationService::class)
        ->cancelBiteshipIfPendingPickup(cancelTestOrder(['id' => null]), 'x'))->toBeFalse();
});

it('daftar kode alasan sama dengan yang didokumentasikan Biteship', function () {
    expect(array_keys(OrderCancellationService::BITESHIP_CANCEL_REASONS))
        ->toBe(['change_courier', 'pickup_delay', 'change_address', 'others']);
});

it('job mencatat log critical kalau paket tidak bisa dibatalkan', function () {
    $service = Mockery::mock(OrderCancellationService::class);
    $service->shouldReceive('cancelBiteshipIfPendingPickup')->once()->andReturnFalse();

    Log::shouldReceive('critical')->once();

    $order = Mockery::mock(Order::class)->makePartial();
    $order->shouldReceive('fresh')->andReturn(cancelTestOrder());
    $order->order_code = 'ORD-TEST';

    (new CancelBiteshipShipment($order, 'Refund'))->handle($service);
});