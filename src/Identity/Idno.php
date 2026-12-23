<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Identity;

/**
 * State number of a legal unit (IDNO): a company, an individual entrepreneur, a farm and so on.
 *
 * A valid format does not prove that the number was ever issued.
 */
final readonly class Idno extends IdentityNumber
{
    protected static function label(): string
    {
        return 'IDNO';
    }

    protected static function firstDigit(): string
    {
        return '1';
    }
}
