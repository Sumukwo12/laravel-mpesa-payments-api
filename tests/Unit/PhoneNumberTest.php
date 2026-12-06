<?php

namespace Tests\Unit;

use App\Support\PhoneNumber;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneNumberTest extends TestCase
{
    public static function validNumbers(): array
    {
        return [
            'local 07' => ['0712345678', '254712345678'],
            'local 01' => ['0112345678', '254112345678'],
            'international' => ['254712345678', '254712345678'],
            'with plus and spaces' => ['+254 712 345 678', '254712345678'],
            'nine digits' => ['712345678', '254712345678'],
        ];
    }

    #[DataProvider('validNumbers')]
    public function test_it_normalizes_valid_numbers(string $input, string $expected): void
    {
        $this->assertSame($expected, PhoneNumber::normalize($input));
    }

    public static function invalidNumbers(): array
    {
        return [['12345'], ['0812345678'], ['25571234567'], ['not a phone']];
    }

    #[DataProvider('invalidNumbers')]
    public function test_it_rejects_invalid_numbers(string $input): void
    {
        $this->expectException(InvalidArgumentException::class);
        PhoneNumber::normalize($input);
    }
}
