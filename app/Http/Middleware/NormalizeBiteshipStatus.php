<?php

namespace App\Http\Middleware;

use Aliziodev\Biteship\Enums\OrderStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Biteship kadang mengirim nilai status yang tidak ada di enum package
 * (mis. "in_transit"), yang membuat package melempar ValueError -> HTTP 500
 * dan memicu retry berulang.
 *
 * Middleware ini berjalan sebelum controller package:
 * - signature diperiksa lebih dulu (aturan sama dengan package), supaya request
 *   tanpa signature yang benar tidak pernah mendapat 200,
 * - nilai yang punya padanan diterjemahkan (ALIASES),
 * - nilai yang benar-benar tidak dikenal dicatat dan dibalas 200 (diabaikan),
 *   supaya Biteship tidak mengulang pengiriman.
 */
class NormalizeBiteshipStatus
{
    /** Status dari Biteship => status yang dikenal package. */
    private const ALIASES = [
        'in_transit' => 'dropping_off',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->input('event') !== 'order.status') {
            return $next($request);
        }

        if (! $this->hasValidSignature($request)) {
            return response()->json(['message' => 'Invalid webhook signature.'], 401);
        }

        $original = (string) $request->input('status');
        $status = self::ALIASES[$original] ?? $original;

        if (OrderStatus::tryFrom($status) === null) {
            Log::warning('Webhook Biteship dengan status tidak dikenal diabaikan', [
                'status'   => $original,
                'order_id' => $request->input('order_id'),
            ]);

            return response()->json(['received' => true, 'ignored' => true]);
        }

        if ($status !== $original) {
            $request->merge(['status' => $status]);
        }

        return $next($request);
    }

    /** Sama dengan verifikasi di WebhookController package. */
    private function hasValidSignature(Request $request): bool
    {
        $key = config('biteship.webhook.signature_key');
        $secret = config('biteship.webhook.signature_secret');

        // Tidak dikonfigurasi: verifikasi dilewati (perilaku package).
        if (! $key || ! $secret) {
            return true;
        }

        $incoming = $request->header($key);

        return $incoming && hash_equals($secret, $incoming);
    }
}