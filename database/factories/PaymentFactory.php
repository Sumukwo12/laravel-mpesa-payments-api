<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'phone' => '2547'.fake()->numerify('########'),
            'amount' => fake()->numberBetween(1, 5000),
            'account_reference' => 'INV-'.fake()->numerify('####'),
            'description' => 'Order',
            'status' => PaymentStatus::Pending,
            'merchant_request_id' => fake()->uuid(),
            'checkout_request_id' => 'ws_CO_'.fake()->unique()->numerify('##############'),
        ];
    }

    public function succeeded(): static
    {
        return $this->state(fn () => [
            'status' => PaymentStatus::Succeeded,
            'result_code' => 0,
            'mpesa_receipt_number' => strtoupper(fake()->bothify('??#?#?#?#?')),
            'paid_at' => now(),
        ]);
    }
}
