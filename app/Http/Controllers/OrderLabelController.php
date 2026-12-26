<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\ShipmentLabelService;
use Illuminate\Http\Response;

class OrderLabelController
{
	public function __invoke(Order $order, ShipmentLabelService $labels): Response
	{
	abort_unless($order->biteshipOrder && filled($order->tracking_number), 404);
		abort_if(
			in_array($order->status, [Order::STATUS_CANCELLED, Order::STATUS_EXPIRED], true)
				|| $order->biteshipOrder->biteship_status === 'cancelled',
			409,
			'Pesanan sudah dibatalkan, label tidak dapat dicetak.'
		);

		return response($labels->render($order), 200, [
			'Content-Type' => 'text/html; charset=UTF-8',
		]);
	}
}
