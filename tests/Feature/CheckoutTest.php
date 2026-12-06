<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\Mpesa\DarajaClient;
use App\Services\Mpesa\FakeDarajaClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['mpesa.simulate' => true]);
        $this->app->forgetInstance(DarajaClient::class);
        $this->app->singleton(DarajaClient::class, fn () => new FakeDarajaClient);
    }

    public function test_the_menu_page_renders(): void
    {
        $this->get('/')->assertOk()->assertSee('Pay with M-Pesa')->assertSee('Demo mode');
    }

    public function test_the_total_is_calculated_on_the_server(): void
    {
        $this->post('/checkout', [
            'phone' => '0712345678',
            'qty' => ['chai' => 2, 'samosa' => 1, 'unknown' => 5],
        ])->assertRedirect();

        // 2 × 80 + 1 × 120; unknown items are ignored
        $this->assertSame(280, Payment::sole()->amount);
    }

    public function test_an_empty_order_is_rejected(): void
    {
        $this->post('/checkout', ['phone' => '0712345678', 'qty' => ['chai' => 0]])
            ->assertSessionHasErrors('qty');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_an_invalid_phone_is_rejected(): void
    {
        $this->post('/checkout', ['phone' => '12345', 'qty' => ['chai' => 1]])
            ->assertSessionHasErrors('phone');
    }

    public function test_the_full_simulated_flow_ends_with_a_receipt(): void
    {
        $this->post('/checkout', ['phone' => '0712345678', 'qty' => ['coffee' => 1]]);
        $payment = Payment::sole();

        $this->get("/checkout/{$payment->id}")->assertSee('Check your phone');
        $this->getJson("/checkout/{$payment->id}/status")->assertExactJson(['status' => 'pending']);

        $this->post("/checkout/{$payment->id}/simulate", ['outcome' => 'paid'])->assertRedirect();

        $payment->refresh();
        $this->assertSame(PaymentStatus::Succeeded, $payment->status);
        $this->get("/checkout/{$payment->id}")
            ->assertSee('Payment received')
            ->assertSee($payment->mpesa_receipt_number);
    }

    public function test_a_cancelled_simulation_shows_try_again(): void
    {
        $this->post('/checkout', ['phone' => '0712345678', 'qty' => ['chai' => 1]]);
        $payment = Payment::sole();

        $this->post("/checkout/{$payment->id}/simulate", ['outcome' => 'cancelled']);

        $this->get("/checkout/{$payment->id}")->assertSee('Payment cancelled')->assertSee('Try again');
    }

    public function test_simulation_is_disabled_outside_demo_mode(): void
    {
        $payment = Payment::factory()->create();
        config(['mpesa.simulate' => false]);

        $this->post("/checkout/{$payment->id}/simulate", ['outcome' => 'paid'])->assertNotFound();
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }
}
