<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InitiatePaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.payments_api.key' => 'test-key',
            'mpesa.consumer_key' => 'ck',
            'mpesa.consumer_secret' => 'cs',
            'mpesa.passkey' => 'passkey',
            'mpesa.shortcode' => '174379',
            'mpesa.callback_url' => 'https://example.test',
            'mpesa.callback_token' => 'secret-token',
        ]);
    }

    private function fakeDaraja(array $stkResponse, int $status = 200): void
    {
        Http::fake([
            '*/oauth/v1/generate*' => Http::response(['access_token' => 'tok', 'expires_in' => '3599']),
            '*/mpesa/stkpush/v1/processrequest' => Http::response($stkResponse, $status),
        ]);
    }

    public function test_it_requires_an_api_key(): void
    {
        $this->postJson('/api/payments', [])->assertUnauthorized();
    }

    public function test_it_validates_input(): void
    {
        $this->withHeader('X-Api-Key', 'test-key')
            ->postJson('/api/payments', ['phone' => '123', 'amount' => 0])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone', 'amount', 'account_reference']);
    }

    public function test_it_sends_an_stk_push_and_stores_a_pending_payment(): void
    {
        $this->fakeDaraja([
            'MerchantRequestID' => 'm-1',
            'CheckoutRequestID' => 'ws_CO_1',
            'ResponseCode' => '0',
            'ResponseDescription' => 'Success. Request accepted for processing',
            'CustomerMessage' => 'Success. Request accepted for processing',
        ]);

        $this->withHeader('X-Api-Key', 'test-key')
            ->postJson('/api/payments', [
                'phone' => '0712345678',
                'amount' => 150,
                'account_reference' => 'INV-1001',
                'description' => 'Order 1001',
            ])
            ->assertStatus(202)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.phone', '2547****5678')
            ->assertJsonPath('data.checkout_request_id', 'ws_CO_1');

        $payment = Payment::sole();
        $this->assertSame('254712345678', $payment->phone);
        $this->assertSame(PaymentStatus::Pending, $payment->status);

        Http::assertSent(function (Request $request) {
            return str_contains($request->url(), 'stkpush')
                && $request['PhoneNumber'] === '254712345678'
                && $request['Amount'] === 150
                && $request['CallBackURL'] === 'https://example.test/api/mpesa/callback/secret-token'
                && $request->hasHeader('Authorization', 'Bearer tok');
        });
    }

    public function test_it_marks_the_payment_failed_when_daraja_rejects_it(): void
    {
        $this->fakeDaraja(['errorCode' => '400.002.02', 'errorMessage' => 'Bad Request - Invalid Amount'], 400);

        $this->withHeader('X-Api-Key', 'test-key')
            ->postJson('/api/payments', [
                'phone' => '0712345678',
                'amount' => 10,
                'account_reference' => 'INV-1002',
            ])
            ->assertStatus(502)
            ->assertJsonPath('error', 'Bad Request - Invalid Amount');

        $this->assertSame(PaymentStatus::Failed, Payment::sole()->status);
    }
}
