<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Rates;

use DateTimeImmutable;
use InvalidArgumentException;

/** The rates for the date were found, but this currency is not among them. */
final class UnknownCurrency extends InvalidArgumentException
{
    public function __construct(string $currency, DateTimeImmutable $date)
    {
        parent::__construct("BNM has no rate for \"{$currency}\" on {$date->format('Y-m-d')}.");
    }
}
