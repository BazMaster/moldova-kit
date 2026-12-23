<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Laravel\Rules;

use BazMaster\MoldovaKit\Identity\Idno;

final class ValidIdno extends ValueRule
{
    protected function group(): string
    {
        return 'idno';
    }

    protected function problem(string $value): ?string
    {
        return Idno::check($value)?->value;
    }
}
