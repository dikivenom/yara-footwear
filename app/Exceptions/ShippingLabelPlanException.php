<?php

namespace App\Exceptions;

use RuntimeException;

/** Paket Biteship belum menyertakan Shipping Label API (butuh Grow atau lebih tinggi). */
class ShippingLabelPlanException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Paket Biteship belum menyertakan Shipping Label API.');
    }
}