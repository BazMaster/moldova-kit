<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Identity;

/**
 * Personal number of an individual (IDNP).
 *
 * A valid format does not prove that the number was ever issued.
 */
final readonly class Idnp extends IdentityNumber
{
    protected static function label(): string
    {
        return 'IDNP';
    }

    protected static function firstDigit(): string
    {
        return '2';
    }
}
