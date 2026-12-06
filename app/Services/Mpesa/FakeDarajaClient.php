<?php

namespace App\Services\Mpesa;

use Illuminate\Support\Str;

/**
 * Stand-in for Daraja used when MPESA_SIMULATE=true, so the checkout demo
 * runs without credentials, a public callback URL or a real phone.
 * The result is then triggered from the demo page.
 */
class FakeDarajaClient extends DarajaClient
{
    public function __construct()
    {
        parent::__construct([]);
    }

    public function stkPush(string $phone, int $amount, string $accountReference, string $description, string $callbackUrl): array
    {
        return [
            'MerchantRequestID' => 'SIM-'.Str::upper(Str::random(8)),
            'CheckoutRequestID' => 'ws_CO_SIM_'.now()->format('YmdHis').Str::upper(Str::random(6)),
            'ResponseCode' => '0',
            'ResponseDescription' => 'Success. Request accepted for processing',
            'CustomerMessage' => 'Success. Request accepted for processing',
        ];
    }

    public function stkQuery(string $checkoutRequestId): array
    {
        // Behave like Daraja while the customer hasn't answered yet.
        throw new MpesaException('The transaction is being processed');
    }

    public function accessToken(): string
    {
        return 'simulated';
    }
}
