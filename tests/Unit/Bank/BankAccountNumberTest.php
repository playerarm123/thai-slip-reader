<?php

namespace Playerarm123\SlipReader\Tests\Unit\Bank;

use Playerarm123\SlipReader\Bank\BankCode;
use Playerarm123\SlipReader\Exceptions\AccountNumberException;
use Playerarm123\SlipReader\Bank\BankAccountNumber;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class BankAccountNumberTest extends TestCase
{
    /**
     * @dataProvider numbersWithoutDigits
     */
    #[DataProvider('numbersWithoutDigits')]
    public function test_account_number_without_digits_throws(string $raw): void
    {
        $this->expectException(AccountNumberException::class);

        BankAccountNumber::fromBank(BankCode::KBANK, $raw);
    }

    public static function numbersWithoutDigits(): array
    {
        return [
            'empty' => [''],
            'spaces' => ['   '],
            'dashes' => ['---'],
            'fully masked' => ['xxx-x-xxxxx-x'],
        ];
    }

    public function test_exception_is_an_invalid_argument_exception(): void
    {
        try {
            BankAccountNumber::fromBank(BankCode::KBANK, '---');
            $this->fail('ต้องโยน exception');
        } catch (InvalidArgumentException $e) {
            $this->assertInstanceOf(AccountNumberException::class, $e);
            $this->assertSame('หมายเลขบัญชีต้องมีตัวเลขอย่างน้อย 1 หลัก', $e->getMessage());
            $this->assertStringNotContainsString('---', $e->getMessage());
        }
    }

    public function test_zero_is_a_valid_digit(): void
    {
        $account = BankAccountNumber::fromBank(BankCode::KBANK, '0');

        $this->assertSame('0', $account->value());
        $this->assertSame('0', $account->getLastFourDigits());
    }

    /**
     * @dataProvider formattedNumbers
     */
    #[DataProvider('formattedNumbers')]
    public function test_value_strips_non_digit_characters(string $raw, string $expected): void
    {
        $account = BankAccountNumber::fromBank(BankCode::KBANK, $raw);

        $this->assertSame($expected, $account->value());
        $this->assertSame($raw, $account->rawValue());
    }

    public static function formattedNumbers(): array
    {
        return [
            'digits only' => ['1234567890', '1234567890'],
            'dashes' => ['123-4-56789-0', '1234567890'],
            'spaces' => [' 123 456 7890 ', '1234567890'],
            'masked with x' => ['xxx-x-x6789-x', 'xxxxx6789x'],
            'masked in the middle' => ['123-4-xxxxx-5', '1234xxxxx5'],
            'masked with uppercase X' => ['XXX-X-X6789-X', 'xxxxx6789x'],
            'masked with asterisk' => ['***-*-*6789-*', 'xxxxx6789x'],
            'masked with bullet' => ['•••-•-•6789-•', 'xxxxx6789x'],
            'thai digits are dropped' => ['๑๒๓4567890', '4567890'],
        ];
    }

    public function test_bank_code_is_kept(): void
    {
        $account = BankAccountNumber::fromBank(BankCode::SCB, '1234567890');

        $this->assertSame(BankCode::SCB, $account->bankCode());
    }

    /**
     * @dataProvider fullNumberCases
     */
    #[DataProvider('fullNumberCases')]
    public function test_is_full_number_follows_bank_length_rules(BankCode $bank, string $raw, bool $expected): void
    {
        $this->assertSame($expected, BankAccountNumber::fromBank($bank, $raw)->isFullNumber());
    }

    public static function fullNumberCases(): array
    {
        return [
            'kbank 10 digits' => [BankCode::KBANK, '1234567890', true],
            'kbank 10 digits with dashes' => [BankCode::KBANK, '123-4-56789-0', true],
            'kbank 9 digits' => [BankCode::KBANK, '123456789', false],
            'kbank 11 digits' => [BankCode::KBANK, '12345678901', false],
            'kbank masked' => [BankCode::KBANK, 'xxx-x-x6789-x', false],
            'kbank masked in the middle' => [BankCode::KBANK, '123-4-xxxxx-5', false],
            'gsb 12 digits' => [BankCode::GSB, '123456789012', true],
            'gsb 15 digits' => [BankCode::GSB, '123456789012345', true],
            'gsb 11 digits' => [BankCode::GSB, '12345678901', false],
            'ghb 10 digits' => [BankCode::GHB, '1234567890', false],
            'ghb 12 digits' => [BankCode::GHB, '123456789012', true],
            'kkp 14 digits' => [BankCode::KKP, '12345678901234', true],
            'bank with unknown lengths' => [BankCode::HSBC, '1234567890', false],
        ];
    }

    public function test_get_last_digits(): void
    {
        $account = BankAccountNumber::fromBank(BankCode::KBANK, '123-4-56789-0');

        $this->assertSame('7890', $account->getLastFourDigits());
        $this->assertSame('890', $account->getLastDigits(3));
        $this->assertSame('567890', $account->getLastDigits(6));
    }

    public function test_get_last_digits_longer_than_value_returns_whole_value(): void
    {
        $account = BankAccountNumber::fromBank(BankCode::KBANK, 'x-6789');

        $this->assertSame('x6789', $account->getLastDigits(10));
    }

    public function test_get_last_digits_keeps_masked_position(): void
    {
        $account = BankAccountNumber::fromBank(BankCode::KBANK, 'xxx-x-x6789-x');

        $this->assertSame('789x', $account->getLastFourDigits());
    }

    /**
     * @dataProvider maskedCases
     */
    #[DataProvider('maskedCases')]
    public function test_is_masked(string $raw, bool $expected): void
    {
        $this->assertSame($expected, BankAccountNumber::fromBank(BankCode::KBANK, $raw)->isMasked());
    }

    public static function maskedCases(): array
    {
        return [
            'full number' => ['123-4-56789-0', false],
            'masked at front and end' => ['xxx-x-x6789-x', true],
            'masked in the middle' => ['123-4-xxxxx-5', true],
        ];
    }

    /**
     * @dataProvider matchCases
     */
    #[DataProvider('matchCases')]
    public function test_matches_compares_only_visible_digits(string $raw, string $other, bool $expected): void
    {
        $account = BankAccountNumber::fromBank(BankCode::KBANK, $raw);

        $this->assertSame($expected, $account->matches($other));
        $this->assertSame($expected, $account->matches(BankAccountNumber::fromBank(BankCode::KBANK, $other)));
    }

    public static function matchCases(): array
    {
        return [
            'same full number' => ['123-4-56789-0', '1234567890', true],
            'different full number' => ['123-4-56789-0', '1234567891', false],
            'masked in the middle matches' => ['123-4-xxxxx-5', '1234567895', true],
            'masked in the middle, last digit differs' => ['123-4-xxxxx-5', '1234567890', false],
            'masked in the middle, first digits differ' => ['123-4-xxxxx-5', '9234567895', false],
            'masked at front and end matches' => ['xxx-x-x6789-x', '1234567890', true],
            'masked at front and end differs' => ['xxx-x-x6789-x', '1234512340', false],
            'different length' => ['123-4-xxxxx-5', '12345678905', false],
            'both masked, visible digits agree' => ['123-4-xxxxx-5', 'xxx-x-x6789-5', true],
            'both masked, no common visible digit' => ['123-4-xxxxx-x', 'xxx-x-x6789-x', false],
        ];
    }

    /**
     * @dataProvider invalidLengths
     */
    #[DataProvider('invalidLengths')]
    public function test_get_last_digits_with_non_positive_length_throws(int $length): void
    {
        $account = BankAccountNumber::fromBank(BankCode::KBANK, '1234567890');

        $this->expectException(AccountNumberException::class);

        $account->getLastDigits($length);
    }

    public static function invalidLengths(): array
    {
        return [
            'zero' => [0],
            'negative' => [-4],
        ];
    }

    public function test_to_array(): void
    {
        $account = BankAccountNumber::fromBank(BankCode::BBL, '123-4-56789-0');

        $this->assertSame([
            'rawValue' => '123-4-56789-0',
            'value' => '1234567890',
            'isMasked' => false,
            'bankCode' => BankCode::BBL,
        ], $account->toArray());
    }
}
