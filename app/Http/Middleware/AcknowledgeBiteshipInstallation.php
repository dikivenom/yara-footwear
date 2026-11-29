<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Saat instalasi, Biteship menguji URL webhook dengan body tanpa field
 * "event" (kosong atau "{}") dan tanpa header signature, lalu mewajibkan
 * respons 200. Webhook asli selalu membawa "event", jadi tetap diteruskan
 * ke package untuk verifikasi signature dan dispatch event.
 */
class AcknowledgeBiteshipInstallation
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isInstallationPing($request)) {
            return response()->json(['ok' => true]);
        }

        return $next($request);
    }

    private function isInstallationPing(Request $request): bool
    {
        return blank($request->input('event'));
    }
}