<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Events\PaymentCompleted;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class MpesaCallbackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mpesa.callback_token' => 'secret-token', 'mpesa.callback_allowed_ips' => []]);
    }

    private function successPayload(string $checkoutId, int $amount): array
    {
        return ['Body' => ['stkCallback' => [
            'MerchantRequestID' => 'm-1',
            'CheckoutRequestID' => $checkoutId,
            'ResultCode' => 0,
            'ResultDesc' => 'The service request is processed successfully.',
            'CallbackMetadata' => ['Item' => [
                ['Name' => 'Amount', 'Value' => $amount],
                ['Name' => 'MpesaReceiptNumber', 'Value' => 'NLJ7RT61SV'],
                ['Name' => 'TransactionDate', 'Value' => 20261206120000],
                ['Name' => 'PhoneNumber', 'Value' => 254712345678],
            ]],
        ]]];
    }

    public function test_it_rejects_a_wrong_token(): void
    {
        $this->postJson('/api/mpesa/callback/wrong', [])->assertNotFound();
    }

    public function test_a_successful_callback_completes_the_payment(): void
    {
        Event::fake([PaymentCompleted::class]);
        $payment = Payment::factory()->create(['amount' => 150]);

        $this->postJson('/api/mpesa/callback/secret-token', $this->successPayload($payment->checkout_request_id, 150))
            ->assertOk()
            ->assertExactJson(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);

        $payment->refresh();
        $this->assertSame(PaymentStatus::Succeeded, $payment->status);
        $this->assertSame('NLJ7RT61SV', $payment->mpesa_receipt_number);
        $this->assertNotNull($payment->paid_at);
        Event::assertDispatchedTimes(PaymentCompleted::class, 1);
    }

    public function test_duplicate_callbacks_are_ignored(): void
    {
        Event::fake([PaymentCompleted::class]);
        $payment = Payment::factory()->create(['amount' => 150]);
        $payload = $this->successPayload($payment->checkout_request_id, 150);

        $this->postJson('/api/mpesa/callback/secret-token', $payload)->assertOk();
        $this->postJson('/api/mpesa/callback/secret-token', $payload)->assertOk();

        Event::assertDispatchedTimes(PaymentCompleted::class, 1);
    }

    public function test_a_cancelled_callback_marks_the_payment_cancelled(): void
    {
        $payment = Payment::factory()->create();

        $this->postJson('/api/mpesa/callback/secret-token', ['Body' => ['stkCallback' => [
            'MerchantRequestID' => 'm-1',
            'CheckoutRequestID' => $payment->checkout_request_id,
            'ResultCode' => 1032,
            'ResultDesc' => 'Request cancelled by user',
        ]]])->assertOk();

        $this->assertSame(PaymentStatus::Cancelled, $payment->fresh()->status);
    }

    public function test_an_amount_mismatch_is_not_treated_as_success(): void
    {
        Event::fake([PaymentCompleted::class]);
        $payment = Payment::factory()->create(['amount' => 500]);

        $this->postJson('/api/mpesa/callback/secret-token', $this->successPayload($payment->checkout_request_id, 1))
            ->assertOk();

        $payment->refresh();
        $this->assertSame(PaymentStatus::Failed, $payment->status);
        $this->assertNull($payment->mpesa_receipt_number);
        Event::assertNotDispatched(PaymentCompleted::class);
    }

    public function test_callbacks_from_ips_outside_the_allowlist_are_rejected(): void
    {
        config(['mpesa.callback_allowed_ips' => ['196.201.214.200']]);

        $this->postJson('/api/mpesa/callback/secret-token', [])->assertForbidden();
    }
}
