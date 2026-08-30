<?php

namespace App\Providers;

use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\MidtransService;
use App\Services\RajaOngkirService;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\Login;
use App\Listeners\MergeSessionCartOnLogin;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
{
    $this->app->singleton(CartService::class);
    $this->app->singleton(CheckoutService::class);
    $this->app->singleton(MidtransService::class);
    $this->app->singleton(RajaOngkirService::class);
}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
            Event::listen(Login::class, MergeSessionCartOnLogin::class);
    }
}
