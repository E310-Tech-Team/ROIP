<?php

namespace Tests\Unit;

use App\Support\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneNumberTest extends TestCase
{
    /**
     * @return array<string, array{string, string, string}>
     */
    public static function numbers(): array
    {
        return [
            'national number' => ['+234', '8012345678', '+2348012345678'],
            'trunk zero dropped' => ['+234', '08012345678', '+2348012345678'],
            'spaces and dashes' => ['+234', '0801 234-5678', '+2348012345678'],
            'full number with plus' => ['+234', '+2348012345678', '+2348012345678'],
            'full number with plus and trunk zero' => ['+234', '+234 0801 234 5678', '+2348012345678'],
            'full number without plus' => ['+234', '2348012345678', '+2348012345678'],
            'full number with 00 prefix' => ['+234', '002348012345678', '+2348012345678'],
            'other country typed with plus' => ['+234', '+44 7911 123456', '+447911123456'],
            'plus number with empty country code' => ['', '+2348012345678', '+2348012345678'],
            'country code without plus' => ['234', '8012345678', '+2348012345678'],
            'missing national number' => ['+234', '', ''],
            'missing country code' => ['', '8012345678', ''],
            'plus only' => ['+234', '+', ''],
        ];
    }

    #[DataProvider('numbers')]
    public function test_normalizes_to_plus_country_code_and_number(string $countryCode, string $national, string $expected): void
    {
        $this->assertSame($expected, PhoneNumber::normalize($countryCode, $national));
    }

    public function test_short_national_number_starting_with_country_digits_is_kept(): void
    {
        // 10 digits or fewer is a plausible national number, not a repeated country code.
        $this->assertSame('+12345678901', PhoneNumber::normalize('+1', '2345678901'));
    }

    public function test_array_input_yields_empty_instead_of_an_error(): void
    {
        $this->assertSame('', PhoneNumber::normalize(['+234'], '8012345678'));
        $this->assertSame('', PhoneNumber::normalize('+234', ['x']));
    }
}
