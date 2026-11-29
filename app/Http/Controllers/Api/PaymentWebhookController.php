<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentWebhookRequest;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;

class PaymentWebhookController extends Controller
{
    public function __invoke(PaymentWebhookRequest $request, PaymentService $payments): JsonResponse
    {
        $processed = $payments->record($request->validated());

        return response()->json([
            'message' => $processed ? 'Payment recorded.' : 'Payment was already processed.',
        ]);
    }
}
