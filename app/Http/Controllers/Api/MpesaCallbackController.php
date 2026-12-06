<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessStkCallback;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MpesaCallbackController extends Controller
{
    public function __invoke(Request $request, string $token): JsonResponse
    {
        $expected = (string) config('mpesa.callback_token');

        if ($expected === '' || ! hash_equals($expected, $token)) {
            abort(404);
        }

        $allowed = config('mpesa.callback_allowed_ips', []);

        if ($allowed !== [] && ! in_array($request->ip(), $allowed, true)) {
            Log::warning('M-Pesa callback from unexpected IP', ['ip' => $request->ip()]);
            abort(403);
        }

        ProcessStkCallback::dispatch($request->all());

        // Daraja only needs an acknowledgement; processing happens in the job.
        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }
}
