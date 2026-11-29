<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class KomerceWebhookController extends Controller
{
    public function handle(Request $request, string $secret)
    {
        abort_unless(hash_equals((string) config('services.komerce_delivery.webhook_secret'), $secret), 404);

        $orderNo = $request->input('order_no');
        $status  = (string) $request->input('status');

        DB::transaction(function () use ($orderNo, $status) {
            $order = Order::where('komerce_order_no', $orderNo)->lockForUpdate()->first();

            if (! $order) {
                Log::warning('Webhook Komerce: order tidak ditemukan', ['order_no' => $orderNo]);
                return;
            }

            $order->shipping_status = $status;

            match (strtolower(trim($status))) {
                'dikirim' => in_array($order->status, [Order::STATUS_PAID, Order::STATUS_PROCESSING], true)
                    ? $order->status = Order::STATUS_SHIPPED : null,
                'selesai' => ! in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true)
                    ? $order->status = Order::STATUS_COMPLETED : null,
                // Dibatalkan di sisi Komerce: kosongkan resi supaya admin bisa kirim ulang.
                'dibatalkan' => $order->fill(['komerce_order_no' => null, 'tracking_number' => null]),
                default => Log::info('Status Komerce tidak dikenali', [
                    'order_no' => $orderNo,
                    'status' => $status,
                ]),
            };

            $order->save(); // booted() mengisi shipped_at dan completed_at otomatis
        });

        return response()->json(['message' => 'ok']);
    }
}