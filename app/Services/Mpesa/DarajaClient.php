<?php

namespace App\Services\Mpesa;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Thin client for Safaricom's Daraja API (Lipa Na M-Pesa Online / STK Push).
 */
class DarajaClient
{
    private const TOKEN_CACHE_KEY = 'mpesa.access_token';

    public function __construct(private readonly array $config) {}

    /**
     * Send an STK Push prompt to the customer's phone.
     *
     * @return array{MerchantRequestID:string,CheckoutRequestID:string,ResponseCode:string,ResponseDescription:string,CustomerMessage:string}
     */
    public function stkPush(string $phone, int $amount, string $accountReference, string $description, string $callbackUrl): array
    {
        $timestamp = now('Africa/Nairobi')->format('YmdHis');

        $response = $this->send('/mpesa/stkpush/v1/processrequest', [
            'BusinessShortCode' => $this->config['shortcode'],
            'Password' => $this->password($timestamp),
            'Timestamp' => $timestamp,
            'TransactionType' => $this->config['transaction_type'],
            'Amount' => $amount,
            'PartyA' => $phone,
            'PartyB' => $this->config['shortcode'],
            'PhoneNumber' => $phone,
            'CallBackURL' => $callbackUrl,
            'AccountReference' => $accountReference,
            'TransactionDesc' => $description,
        ]);

        if (($response['ResponseCode'] ?? null) !== '0') {
            throw new MpesaException(
                $response['errorMessage'] ?? $response['ResponseDescription'] ?? 'STK push was rejected',
                $response,
            );
        }

        return $response;
    }

    /**
     * Ask Daraja for the current status of an STK Push request.
     * Useful when a callback never arrives.
     */
    public function stkQuery(string $checkoutRequestId): array
    {
        $timestamp = now('Africa/Nairobi')->format('YmdHis');

        return $this->send('/mpesa/stkpushquery/v1/query', [
            'BusinessShortCode' => $this->config['shortcode'],
            'Password' => $this->password($timestamp),
            'Timestamp' => $timestamp,
            'CheckoutRequestID' => $checkoutRequestId,
        ]);
    }

    public function accessToken(): string
    {
        // Daraja tokens live for 3600s; refresh a little early.
        return Cache::remember(self::TOKEN_CACHE_KEY, 3500, function () {
            try {
                $response = $this->http()
                    ->withBasicAuth((string) $this->config['consumer_key'], (string) $this->config['consumer_secret'])
                    ->get('/oauth/v1/generate', ['grant_type' => 'client_credentials']);
            } catch (ConnectionException $e) {
                throw new MpesaException('Could not reach Daraja: '.$e->getMessage());
            }

            $token = $response->json('access_token');

            if (! $response->successful() || ! $token) {
                throw new MpesaException('Failed to obtain Daraja access token', (array) $response->json());
            }

            return $token;
        });
    }

    private function send(string $path, array $payload): array
    {
        try {
            $response = $this->http()
                ->withToken($this->accessToken())
                ->post($path, $payload);
        } catch (ConnectionException $e) {
            throw new MpesaException('Could not reach Daraja: '.$e->getMessage());
        }

        if ($response->status() === 401) {
            // Token may have been revoked early; drop it so the next call refreshes.
            Cache::forget(self::TOKEN_CACHE_KEY);
        }

        $body = (array) $response->json();

        if ($response->failed()) {
            throw new MpesaException($body['errorMessage'] ?? 'Daraja request failed', $body, $response->status());
        }

        return $body;
    }

    private function password(string $timestamp): string
    {
        return base64_encode($this->config['shortcode'].$this->config['passkey'].$timestamp);
    }

    private function http(): PendingRequest
    {
        $env = $this->config['env'] === 'production' ? 'production' : 'sandbox';

        return Http::baseUrl($this->config['base_urls'][$env])
            ->acceptJson()
            ->timeout($this->config['timeout']);
    }
}
