<?php

namespace App\Services;

class StockUnavailableException extends \Exception
{
    public function __construct(
        string $message,
        public readonly array $shortages = [],
    ) {
        parent::__construct($message);
    }
}