<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Laravel;

use DateTimeImmutable;
use Illuminate\Support\Facades\Date;
use Psr\Clock\ClockInterface;

/**
 * The clock of Laravel, so that travelTo() in tests works for exchange rates too.
 *
 * @internal
 */
final class LaravelClock implements ClockInterface
{
    public function now(): DateTimeImmutable
    {
        return Date::now()->toDateTimeImmutable();
    }
}
