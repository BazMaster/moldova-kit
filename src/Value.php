<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit;

use JsonSerializable;
use SensitiveParameter;
use Stringable;

/**
 * A value that has already been checked. An object of this type always holds a valid, normalized string.
 *
 * SensitiveParameter keeps the input out of stack traces: it can be personal data.
 */
abstract readonly class Value implements JsonSerializable, Stringable
{
    final private function __construct(public string $value) {}

    /** Name of the value for error messages. */
    abstract protected static function label(): string;

    /** Removes the differences in writing that do not change the meaning. */
    abstract protected static function normalize(string $input): string;

    /** Finds the first problem in an already normalized value. */
    abstract protected static function findProblem(string $value): ?Reason;

    /** Returns null when the input is valid, otherwise the reason why it is not. */
    final public static function check(#[SensitiveParameter] string $input): ?Reason
    {
        $value = static::normalize($input);

        return $value === '' ? Reason::Blank : static::findProblem($value);
    }

    final public static function isValid(#[SensitiveParameter] string $input): bool
    {
        return static::check($input) === null;
    }

    /** @throws InvalidValue */
    final public static function parse(#[SensitiveParameter] string $input): static
    {
        $reason = static::check($input);

        if ($reason !== null) {
            throw new InvalidValue(static::label(), $reason);
        }

        return new static(static::normalize($input));
    }

    final public static function tryParse(#[SensitiveParameter] string $input): ?static
    {
        return static::isValid($input) ? new static(static::normalize($input)) : null;
    }

    final public function __toString(): string
    {
        return $this->value;
    }

    final public function jsonSerialize(): string
    {
        return $this->value;
    }
}
