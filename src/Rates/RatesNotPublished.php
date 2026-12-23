<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Rates;

use DateTimeImmutable;
use RuntimeException;

/** BNM answered, but it has no rates for this date, for example because the date is in the future. */
final class RatesNotPublished extends RuntimeException
{
    public function __construct(DateTimeImmutable $date)
    {
        parent::__construct("BNM has no published rates for {$date->format('Y-m-d')}.");
    }
}
