<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function isFinal(): bool
    {
        return $this !== self::Pending;
    }

    /**
     * Map a Daraja ResultCode to a payment status.
     * 0 = success, 1032 = cancelled by user, anything else = failed.
     */
    public static function fromResultCode(int $code): self
    {
        return match ($code) {
            0 => self::Succeeded,
            1032 => self::Cancelled,
            default => self::Failed,
        };
    }
}
