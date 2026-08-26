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
];
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orderDetails(): HasMany
{
    return $this->hasMany(OrderDetail::class);
}

    public function promoCode() : BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function payments() : HasMany
    {
        return $this->hasMany(Payment::class);
    }
    public static function generateOrderCode()
    {
        do {
            $code = 'ORD-' . strtoupper(Str::random(10)); //ORD-A9K3X7LQ2P
        } while (self::where('order_code', $code)->exists());

        return $code; //ORD-A9K3X7LQ2P
    }

    public function getRouteKeyName(): string
{
    return 'order_code';
}
}
