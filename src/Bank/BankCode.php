<?php

namespace Playerarm123\SlipReader\Bank;

enum BankCode: string
{
    case BBL = '002';
    case KBANK = '004';
    case KTB = '006';
    case JPMC = '008';
    case OCBC = '009';
    case TTB = '011';
    case SCB = '014';
    case CITI = '017';
    case SMBC = '018';
    case SCBT = '020';
    case CIMB = '022';
    case UOB = '024';
    case BAY = '025';
    case IOBA = '029';
    case GSB = '030';
    case HSBC = '031';
    case DB = '032';
    case GHB = '033';
    case BAAC = '034';
    case EXIM = '035';
    case MHCB = '039';
    case BNPP = '045';
    case BOC = '052';
    case ISBT = '066';
    case TISCO = '067';
    case KKP = '069';
    case ICBCT = '070';
    case TCD = '071';
    case LHFG = '073';
    case ANZ = '079';
    case CLICX = '088';

    /**
     * Supported account number lengths.
     *
     * Empty array means unknown / not verified.
     */
    public function accountNumberLengths(): array
    {
        return match ($this) {
            self::BBL,
            self::KBANK,
            self::KTB,
            self::TTB,
            self::SCB,
            self::CITI,
            self::SCBT,
            self::CIMB,
            self::UOB,
            self::BAY,
            self::EXIM,
            self::ISBT,
            self::ICBCT,
            self::TCD,
            self::LHFG => [10],

            self::GSB => [10,12, 15],
            self::GHB => [12],
            self::BAAC => [10, 12],
            self::BOC => [15],
            self::TISCO,
            self::KKP => [10,14],

            default => [],
        };
    }

    /**
     * Validate account number format.
     */
    public function isValidAccountNumber(string $accountNumber): bool
    {
        $lengths = $this->accountNumberLengths();

        if (empty($lengths)) {
            return false;
        }

        return ctype_digit($accountNumber)
            && in_array(strlen($accountNumber), $lengths, true);
    }

    /**
     * Get bank from integer code.
     */
    public static function fromInt(int $code): ?self
    {
        $strCode = str_pad(
            (string) $code,
            3,
            '0',
            STR_PAD_LEFT
        );

        return self::tryFrom($strCode);
    }
}
