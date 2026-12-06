<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\InitiatePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Services\Mpesa\MpesaException;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'status' => ['nullable', Rule::enum(PaymentStatus::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $payments = Payment::query()
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate($request->integer('per_page', 20));

        return PaymentResource::collection($payments);
    }

    public function store(InitiatePaymentRequest $request): JsonResponse
    {
        try {
            $payment = $this->payments->initiate(
                phone: $request->normalizedPhone(),
                amount: (int) $request->validated('amount'),
                accountReference: $request->validated('account_reference'),
                description: $request->validated('description'),
            );
        } catch (MpesaException $e) {
            return response()->json([
                'message' => 'M-Pesa could not start the payment.',
                'error' => $e->getMessage(),
            ], 502);
        }

        return (new PaymentResource($payment))
            ->additional(['message' => 'STK push sent. Ask the customer to enter their M-Pesa PIN.'])
            ->response()
            ->setStatusCode(202);
    }

    public function show(Payment $payment): PaymentResource
    {
        return new PaymentResource($payment);
    }

    public function refresh(Payment $payment): PaymentResource|JsonResponse
    {
        try {
            return new PaymentResource($this->payments->refresh($payment));
        } catch (MpesaException $e) {
            // Daraja returns an error while the customer is still entering their PIN.
            return response()->json([
                'message' => 'Status not available yet.',
                'error' => $e->getMessage(),
                'data' => new PaymentResource($payment),
            ], 409);
        }
    }
}
