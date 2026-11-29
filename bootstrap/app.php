<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Percayai proxy ngrok agar Laravel mengenali scheme HTTPS dan host request.
        // Di production, ganti '*' dengan IP proxy/load balancer yang sebenarnya.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'customer' => \App\Http\Middleware\EnsureCustomer::class,
        ]);

        $middleware->redirectGuestsTo(fn() => route('account'));
        $middleware->validateCsrfTokens(except: [
            'midtrans/callback',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
