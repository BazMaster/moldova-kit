<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit;

use InvalidArgumentException;

/**
 * The rejected value is left out of the message on purpose: it can be personal data,
 * and exception messages often end up in logs.
 */
final class InvalidValue extends InvalidArgumentException
{
    public function __construct(string $label, public readonly Reason $reason)
    {
        parent::__construct("Invalid {$label}: {$reason->message()}.");
    }
}
