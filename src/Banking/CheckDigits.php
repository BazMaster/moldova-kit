<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Banking;

/**
 * IBAN check digits: ISO 7064, MOD 97-10.
 *
 * @internal
 */
final class CheckDigits
{
    /** @param string $bban the part of the IBAN after the check digits, A-Z and 0-9 only */
    public static function calculate(string $country, string $bban): string
    {
        $remainder = self::remainder($bban.$country.'00');

        return str_pad((string) (98 - $remainder), 2, '0', STR_PAD_LEFT);
    }

    /** Remainder of a long number divided by 97, where A = 10, B = 11 ... Z = 35. */
    private static function remainder(string $characters): int
    {
        $remainder = 0;

        foreach (str_split($characters) as $character) {
            $number = ctype_digit($character) ? (int) $character : ord($character) - ord('A') + 10;
            $remainder = ($remainder * ($number > 9 ? 100 : 10) + $number) % 97;
        }

        return $remainder;
    }
}
