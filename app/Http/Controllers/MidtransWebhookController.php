<?php

namespace App\Http\Controllers;

use App\Services\MidtransService;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function handle(Request $request, MidtransService $midtransService)
    {
        try {
            $midtransService->handleCallback($request->all());
        } catch (\Exception $e) {
            \Log::error('Midtrans webhook error: ' . $e->getMessage());
            return response()->json(['message' => $e->getMessage()], 400);
        }

        return response()->json(['message' => 'ok']);
    }
}