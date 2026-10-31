<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
 protected $fillable = [
    'code',

    'discount_target',

    'product_discount_type',
    'product_discount_value',

    'shipping_discount_type',
    'shipping_discount_value',
    'max_shipping_discount',

    'max_usage',
    'used_count',
    'min_order',
    'start_date',
    'end_date',
];

protected $casts = [
    'product_discount_value' => 'decimal:2',
    'shipping_discount_value' => 'decimal:2',
    'start_date' => 'datetime',
    'end_date' => 'datetime',
];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
