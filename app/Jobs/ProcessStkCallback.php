<?php

namespace App\Jobs;

use App\Services\PaymentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Processes a Daraja callback off the request cycle so Safaricom always gets
 * a fast acknowledgement.
 */
class ProcessStkCallback implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [5, 30, 120];

    public function __construct(public readonly array $payload) {}

    public function handle(PaymentService $payments): void
    {
        $payments->handleCallback($this->payload);
    }
}
