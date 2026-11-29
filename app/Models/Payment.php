<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'method',
        'status',
        'transaction_id',
        'payment_type',
        'midtrans_order_id',
        'midtrans_transaction_id',
        'snap_token',
        'transaction_status',
        'fraud_status',
        'payload',
        'paid_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'paid_at' => 'datetime',
    ];

    // relasi ke order
    public function order() : BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isPaid()
    {
        return $this->status === 'paid';
    }
}
