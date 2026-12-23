<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Rates;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * Calendar days in Moldova, always at midnight.
 *
 * @internal
 */
final class Day
{
    private const string TIMEZONE = 'Europe/Chisinau';

    /** The day that is written on the caller's calendar. The time and the time zone are dropped. */
    public static function of(DateTimeInterface $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date->format('Y-m-d'), new DateTimeZone(self::TIMEZONE));
    }

    /** The day it is in Moldova at this moment. */
    public static function inMoldova(DateTimeImmutable $moment): DateTimeImmutable
    {
        return $moment->setTimezone(new DateTimeZone(self::TIMEZONE))->setTime(0, 0);
    }

    /** Reads a date written as 22.12.2026. Returns null when there is no such day. */
    public static function fromBnm(string $text): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!d.m.Y', $text, new DateTimeZone(self::TIMEZONE));

        return $date !== false && $date->format('d.m.Y') === $text ? $date : null;
    }
}
