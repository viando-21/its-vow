<?php

namespace App\Http\Controllers;

use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransWebhookController extends Controller
{
    public function __construct(
        protected MidtransService $midtransService
    ) {}

    /**
     * Handle incoming notification webhook from Midtrans
     */
    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();
        $clientIp = $request->ip();

        Log::info('Midtrans Webhook Received', [
            'ip' => $clientIp,
            'order_id' => $payload['order_id'] ?? null,
            'transaction_status' => $payload['transaction_status'] ?? null,
        ]);

        if (empty($payload)) {
            $rawContent = $request->getContent();
            $payload = json_decode($rawContent, true) ?? [];
        }

        try {
            $result = $this->midtransService->processNotification($payload, $clientIp);

            if (($result['status'] ?? '') === 'error') {
                return response()->json($result, 400);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Notification handled successfully',
                'data' => $result,
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Midtrans Webhook Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Server error processing webhook notification',
            ], 500);
        }
    }
}
