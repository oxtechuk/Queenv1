<?php

namespace App\Http\Controllers\Api\Webhooks;

use App\Http\Controllers\Controller;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MoyasarController extends Controller
{
    public function __invoke(Request $request, PaymentService $payments): JsonResponse
    {
        $res = $payments->handleWebhook('moyasar', $request);

        return response()->json(['ok' => $res['ok']], $res['status']);
    }
}
