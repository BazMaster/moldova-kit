<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Laravel\Rules;

use BazMaster\MoldovaKit\Phone\Phone;

final class ValidPhone extends ValueRule
{
    /** @param bool $mobileOnly accept only mobile numbers, for example to send an SMS */
    public function __construct(private readonly bool $mobileOnly = false) {}

    protected function group(): string
    {
        return 'phone';
    }

    protected function problem(string $value): ?string
    {
        $reason = Phone::check($value);

        if ($reason !== null) {
            return $reason->value;
        }

        return $this->mobileOnly && ! Phone::parse($value)->isMobile() ? 'not_mobile' : null;
    }
}
