<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Identity;

use BazMaster\MoldovaKit\Reason;
use BazMaster\MoldovaKit\Value;

/**
 * The format shared by IDNP and IDNO: 13 digits, and the first one tells which of the two it is.
 *
 * The last digit is a check digit, but no official text we could open explains how to calculate it.
 * So it is not verified here. See docs/sources.md.
 */
abstract readonly class IdentityNumber extends Value
{
    private const int LENGTH = 13;

    abstract protected static function firstDigit(): string;

    protected static function normalize(string $input): string
    {
        return $input;
    }

    protected static function findProblem(string $value): ?Reason
    {
        return match (true) {
            ! ctype_digit($value) => Reason::InvalidCharacters,
            strlen($value) !== self::LENGTH => Reason::WrongLength,
            $value[0] !== static::firstDigit() => Reason::WrongPrefix,
            default => null,
        };
    }
}
