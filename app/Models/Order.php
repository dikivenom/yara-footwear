<?php

namespace App\Models;

use Aliziodev\Biteship\Support\HasBiteship;
use App\Models\PromoCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Aliziodev\Biteship\Enums\OrderStatus;
use App\Support\ShipmentStatus;

class Order extends Model
{

use HasBiteship;
    protected $fillable = [
        'user_id',
        'promo_code_id',
        'order_code',

        // payment
        'payment_status',
        'payment_type',
        'midtrans_transaction_id',
        'midtrans_order_id',
        'payment_url',
        'paid_at',

        // customer
        'name',
        'phone',
        'email',
        'address',
        'city',
        'post_code',

        // shipping
        'destination_area_id',
        'destination_latitude',
        'destination_longitude',
        'courier',
        'shipping_service',
        'tracking_number',
        'shipping_status',
        'shipped_at',
        'completed_at',

        // pricing
        'subtotal',
        'delivery_fee',
        'discount',
        'grand_total',

        // status
        'status',
        'expires_at',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
        'refund_status',
        'refunded_at',
    ];

  protected $casts = [
        'expires_at'   => 'datetime',
        'paid_at'      => 'datetime',
        'shipped_at'   => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'refunded_at'  => 'datetime',
    ];

    // Alamat lengkap untuk ditampilkan; kode pos tidak diulang
    // kalau sudah termasuk di nama area Biteship.
    protected function fullAddress(): Attribute
    {
        return Attribute::get(function () {
            $parts = [$this->address, $this->city];

            if ($this->post_code && ! str_contains((string) $this->city, (string) $this->post_code)) {
                $parts[] = $this->post_code;
            }

            return collect($parts)->map(fn ($p) => trim((string) $p, ' ,'))->filter()->implode(', ');
        });
    }

    public const STATUS_PENDING    = 'pending';
    public const STATUS_PAID       = 'paid';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SHIPPED    = 'shipped';
    public const STATUS_COMPLETED  = 'completed';
    public const STATUS_EXPIRED    = 'expired';
    public const STATUS_CANCELLED  = 'cancelled';

    protected static function booted(): void
    {
        static::updating(function (self $order): void {
            if (! $order->isDirty('status')) {
                return;
            }

            if ($order->status === self::STATUS_SHIPPED && ! $order->shipped_at) {
                $order->shipped_at = now();
            }

            if ($order->status === self::STATUS_COMPLETED && ! $order->completed_at) {
                $order->completed_at = now();
            }

            if ($order->status === self::STATUS_COMPLETED) {
    $order->shipped_at ??= now();
    $order->completed_at ??= now();
}
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrderDetail::class);
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function scopeWhereBiteshipOrderId(Builder $query, string $biteshipOrderId): Builder
    {
        return $query->whereHas(
            'biteshipOrder',
            fn (Builder $q) => $q->where('biteship_order_id', $biteshipOrderId)
        );
    }

    // Label status kurir dalam Bahasa Indonesia, mis. "Ditahan".
protected function shippingStatusLabel(): Attribute
{
    return Attribute::get(fn () => $this->shipping_status
        ? (OrderStatus::tryFrom($this->shipping_status)?->label() ?? $this->shipping_status)
        : null);
}

// Pesan untuk pembeli kalau pengiriman bermasalah (ditahan, retur, dibatalkan, dst.).
protected function shippingProblem(): Attribute
{
    return Attribute::get(fn () => ShipmentStatus::problemMessage($this->shipping_status));
}

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeExpiredPending($query)
    {
        return $query->where('status', self::STATUS_PENDING)
            ->where('expires_at', '<', now());
    }

    public static function generateOrderCode()
    {
        do {
            $code = 'ORD-' . strtoupper(Str::random(10));
        } while (self::where('order_code', $code)->exists());

        return $code;
    }

    public function getRouteKeyName(): string
    {
        return 'order_code';
    }

    public function canBeCancelledByAdmin(): bool
    {
        if (in_array($this->status, [
            self::STATUS_SHIPPED,
            self::STATUS_COMPLETED,
            self::STATUS_CANCELLED,
            self::STATUS_EXPIRED,
        ], true)) {
            return false;
        }

        if ($this->biteshipOrder) {
            if ($this->biteshipOrder->picked_at !== null) {
                return false;
            }

            return $this->biteshipOrder->canCancel();
        }

        return true;
    }
}