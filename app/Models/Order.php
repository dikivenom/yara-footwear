<?php

namespace App\Models;

use App\Models\PromoCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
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

        // pricing
        'subtotal',
        'delivery_fee',
        'discount',
        'grand_total',

        // status
        'status',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'paid_at'    => 'datetime',
    ];

    public const STATUS_PENDING   = 'pending';
    public const STATUS_PAID      = 'paid';
    public const STATUS_EXPIRED   = 'expired';
    public const STATUS_CANCELLED = 'cancelled';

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
}