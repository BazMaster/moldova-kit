<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Laravel\Rules;

use BazMaster\MoldovaKit\Banking\Iban;

final class ValidIban extends ValueRule
{
    protected function group(): string
    {
        return 'iban';
    }

    protected function problem(string $value): ?string
    {
        return Iban::check($value)?->value;
    }
}
