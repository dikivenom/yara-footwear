<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\ShipmentLabelService;
use Illuminate\Http\Response;

class OrderLabelController
{
	public function __invoke(Order $order, ShipmentLabelService $labels): Response
	{
		abort_unless($order->biteshipOrder, 404);

		return response($labels->render($order), 200, [
			'Content-Type' => 'text/html; charset=UTF-8',
		]);
	}
}
