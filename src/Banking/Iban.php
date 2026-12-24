<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Banking;

use BazMaster\MoldovaKit\Reason;
use BazMaster\MoldovaKit\Value;

/**
 * IBAN of an account in Moldova: MD, 2 check digits, 2 characters of the bank, 18 characters of the account.
 *
 * Spaces, line breaks and lower case letters are accepted and normalized. A valid IBAN does not prove that the account exists.
 */
final readonly class Iban extends Value
{
    private const string COUNTRY = 'MD';

    private const int LENGTH = 24;

    /** Two characters that BNM assigns to the bank. */
    public function bankCode(): string
    {
        return substr($this->value, 4, 2);
    }

    /**
     * Official name of the bank or other participant with this code, in Romanian.
     *
     * Null means that the code is not in the list of BNM that this version of the package has. The IBAN is still valid.
     */
    public function bankName(): ?string
    {
        return BankList::name($this->bankCode());
    }

    public function accountNumber(): string
    {
        return substr($this->value, 6);
    }

    /** Groups of four characters, for paper and screens. */
    public function format(): string
    {
        return implode(' ', str_split($this->value, 4));
    }

    protected static function label(): string
    {
        return 'IBAN';
    }

    protected static function normalize(string $input): string
    {
        return strtoupper(str_replace([' ', "\u{00A0}", "\u{202F}", "\t", "\r", "\n"], '', $input));
    }

    protected static function findProblem(string $value): ?Reason
    {
        return match (true) {
            ! ctype_alnum($value) => Reason::InvalidCharacters,
            ! str_starts_with($value, self::COUNTRY) => Reason::WrongCountry,
            strlen($value) !== self::LENGTH => Reason::WrongLength,
            substr($value, 2, 2) !== CheckDigits::calculate(self::COUNTRY, substr($value, 4)) => Reason::WrongCheckDigits,
            default => null,
        };
    }
}
