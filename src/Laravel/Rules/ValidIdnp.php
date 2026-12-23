<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Laravel\Rules;

use BazMaster\MoldovaKit\Identity\Idnp;

final class ValidIdnp extends ValueRule
{
    protected function group(): string
    {
        return 'idnp';
    }

    protected function problem(string $value): ?string
    {
        return Idnp::check($value)?->value;
    }
}
