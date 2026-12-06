<?php

namespace App\Events;

use App\Models\Payment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired once when a payment succeeds. Hook listeners here to fulfil the
 * order, send a receipt SMS, notify the merchant, etc.
 */
class PaymentCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Payment $payment) {}
}
