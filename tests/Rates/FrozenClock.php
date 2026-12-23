<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Tests\Rates;

use DateTimeImmutable;
use DateTimeZone;
use Psr\Clock\ClockInterface;

final class FrozenClock implements ClockInterface
{
    private DateTimeImmutable $now;

    public function __construct(string $timeInMoldova)
    {
        $this->set($timeInMoldova);
    }

    public function set(string $timeInMoldova): void
    {
        // Kept in UTC, as on most servers.
        $this->now = (new DateTimeImmutable($timeInMoldova, new DateTimeZone('Europe/Chisinau')))
            ->setTimezone(new DateTimeZone('UTC'));
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }
}
