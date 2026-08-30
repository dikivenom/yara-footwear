<?php

namespace App\Listeners;

use App\Services\CartService;
use Illuminate\Auth\Events\Login;

class MergeSessionCartOnLogin
{
    /**
     * Create the event listener.
     */
    public function __construct(
        protected CartService $cartService
    ) {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(Login $event): void
    {
        $this->cartService->mergeSessionCartToDatabase();
    }
}