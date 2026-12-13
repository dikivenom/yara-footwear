<?php

namespace App\Http\Controllers;

use App\Exceptions\ShippingLabelPlanException;
use App\Models\Order;
use App\Services\BiteshipShippingLabelService;
use Illuminate\Http\Response;
use Throwable;

class ShippingLabelController
{
    public function __invoke(Order $order, BiteshipShippingLabelService $labels): Response
    {
        abort_unless($order->biteshipOrder, 404);

        try {
            $pdf = $labels->pdf(
                $order,
                array_keys(BiteshipShippingLabelService::OPTIONS),
                '10x15cm',
            );
        } catch (ShippingLabelPlanException $exception) {
            return response($exception->getMessage(), 422, ['Content-Type' => 'text/plain; charset=UTF-8']);
        } catch (Throwable $exception) {
            report($exception);

            return response('Label resi belum dapat dibuat. Silakan coba kembali beberapa saat lagi.', 503, [
                'Content-Type' => 'text/plain; charset=UTF-8',
            ]);
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="resi-' . $order->order_code . '.pdf"',
        ]);
    }
}