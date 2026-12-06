<?php

namespace App\Services\Mpesa;

use RuntimeException;

class MpesaException extends RuntimeException
{
    public function __construct(string $message, public readonly array $response = [], int $code = 0)
    {
        parent::__construct($message, $code);
    }
}
