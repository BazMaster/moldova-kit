<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Laravel\Rules;

use BazMaster\MoldovaKit\Reason;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Turns the reason of a rejected value into a translated message. */
abstract class ValueRule implements ValidationRule
{
    /** Group of messages in lang/{locale}/validation.php. */
    abstract protected function group(): string;

    /** Key of the message inside the group, or null when the value is valid. */
    abstract protected function problem(string $value): ?string;

    final public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Forms and JSON can send a number instead of a string.
        $problem = is_string($value) || is_int($value)
            ? $this->problem((string) $value)
            : Reason::InvalidCharacters->value;

        if ($problem !== null) {
            $fail("moldova-kit::validation.{$this->group()}.{$problem}")->translate();
        }
    }
}
