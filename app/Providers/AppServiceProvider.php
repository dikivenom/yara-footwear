<?php

namespace App\Providers;

use Aliziodev\Biteship\Contracts\BiteshipClientInterface;
use Aliziodev\Biteship\Http\MockBiteshipClient;
use App\Listeners\MergeSessionCartOnLogin;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\MidtransService;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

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
        if (! $this->app->isProduction() && config('biteship.mock')) {
            $this->app->bind(BiteshipClientInterface::class, MockBiteshipClient::class);
        }
}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Login::class, MergeSessionCartOnLogin::class);
        FilamentTimezone::set('Asia/Jakarta');
    }
}
