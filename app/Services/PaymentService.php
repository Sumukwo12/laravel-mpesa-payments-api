<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Events\PaymentCompleted;
use App\Models\Payment;
use App\Services\Mpesa\DarajaClient;
use App\Services\Mpesa\MpesaException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    public function __construct(private readonly DarajaClient $daraja) {}

    /**
     * Record a pending payment and send the STK Push prompt to the customer.
     */
    public function initiate(string $phone, int $amount, string $accountReference, ?string $description = null): Payment
    {
        $payment = Payment::create([
            'phone' => $phone,
            'amount' => $amount,
            'account_reference' => $accountReference,
            'description' => $description,
            'status' => PaymentStatus::Pending,
        ]);

        try {
            $response = $this->daraja->stkPush(
                phone: $phone,
                amount: $amount,
                accountReference: $accountReference,
                description: $description ?: 'Payment',
                callbackUrl: $this->callbackUrl(),
            );
        } catch (MpesaException $e) {
            $payment->update([
                'status' => PaymentStatus::Failed,
                'result_desc' => mb_substr($e->getMessage(), 0, 255),
            ]);

            throw $e;
        }

        $payment->update([
            'merchant_request_id' => $response['MerchantRequestID'] ?? null,
            'checkout_request_id' => $response['CheckoutRequestID'] ?? null,
        ]);

        return $payment;
    }

    /**
     * Apply a Daraja STK callback. Safe to call more than once for the same
     * request: once a payment is final, repeat callbacks are ignored.
     */
    public function handleCallback(array $payload): ?Payment
    {
        $callback = Arr::get($payload, 'Body.stkCallback');

        if (! is_array($callback) || empty($callback['CheckoutRequestID'])) {
            Log::warning('M-Pesa callback missing stkCallback body', ['payload' => $payload]);

            return null;
        }

        return DB::transaction(function () use ($callback, $payload) {
            $payment = Payment::where('checkout_request_id', $callback['CheckoutRequestID'])
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                Log::warning('M-Pesa callback for unknown CheckoutRequestID', ['id' => $callback['CheckoutRequestID']]);

                return null;
            }

            if ($payment->status->isFinal()) {
                return $payment; // duplicate delivery
            }

            $resultCode = (int) ($callback['ResultCode'] ?? -1);
            $status = PaymentStatus::fromResultCode($resultCode);
            $meta = $this->metadata($callback);
            $resultDesc = $callback['ResultDesc'] ?? null;

            if ($status === PaymentStatus::Succeeded && isset($meta['Amount']) && (int) $meta['Amount'] !== $payment->amount) {
                Log::error('M-Pesa amount mismatch', ['payment' => $payment->id, 'expected' => $payment->amount, 'got' => $meta['Amount']]);
                $status = PaymentStatus::Failed;
                $resultDesc = "Amount mismatch: expected {$payment->amount}, received {$meta['Amount']}";
            }

            $payment->update([
                'status' => $status,
                'result_code' => $resultCode,
                'result_desc' => $resultDesc,
                'mpesa_receipt_number' => $status === PaymentStatus::Succeeded ? ($meta['MpesaReceiptNumber'] ?? null) : null,
                'paid_at' => $status === PaymentStatus::Succeeded ? now() : null,
                'callback_payload' => $payload,
            ]);

            if ($status === PaymentStatus::Succeeded) {
                PaymentCompleted::dispatch($payment);
            }

            return $payment;
        });
    }

    /**
     * Ask Daraja for the latest status. Used when a callback is late or lost.
     */
    public function refresh(Payment $payment): Payment
    {
        if ($payment->status->isFinal() || ! $payment->checkout_request_id) {
            return $payment;
        }

        $response = $this->daraja->stkQuery($payment->checkout_request_id);

        if (! isset($response['ResultCode'])) {
            return $payment; // still processing
        }

        $status = PaymentStatus::fromResultCode((int) $response['ResultCode']);

        // The query API does not return the receipt number, so a success here
        // is recorded without one; the callback (if it arrives) fills it in.
        $payment->update([
            'status' => $status,
            'result_code' => (int) $response['ResultCode'],
            'result_desc' => $response['ResultDesc'] ?? null,
            'paid_at' => $status === PaymentStatus::Succeeded ? now() : null,
        ]);

        if ($status === PaymentStatus::Succeeded) {
            PaymentCompleted::dispatch($payment);
        }

        return $payment;
    }

    public function callbackUrl(): string
    {
        return rtrim((string) config('mpesa.callback_url'), '/')
            .'/api/mpesa/callback/'
            .config('mpesa.callback_token');
    }

    /**
     * Flatten CallbackMetadata.Item[] into [Name => Value].
     */
    private function metadata(array $callback): array
    {
        $items = Arr::get($callback, 'CallbackMetadata.Item', []);

        return collect($items)
            ->filter(fn ($item) => isset($item['Name']))
            ->mapWithKeys(fn ($item) => [$item['Name'] => $item['Value'] ?? null])
            ->all();
    }
}
