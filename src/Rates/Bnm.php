<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Rates;

use DateTimeImmutable;
use DateTimeInterface;
use Psr\Clock\ClockInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * Official exchange rates with a cache.
 *
 * On a day without new rates (weekend, holiday) you get the latest earlier ones: they are still in force.
 * When BNM cannot be reached you get the last known ones, and isStale is true.
 * Without a cache every call asks BNM, and there is no last known rate.
 */
final readonly class Bnm
{
    /** Rates that are older than this are never returned. Longer than any holiday break. */
    private const int MAX_AGE_DAYS = 10;

    private ?RateCache $cache;

    /**
     * @param  int  $refreshAfter  seconds before asking again for a day that may still get new rates
     * @param  int  $retryAfter  seconds to leave BNM alone after a failure
     */
    public function __construct(
        private BnmClient $client,
        ?CacheInterface $cache = null,
        private ?ClockInterface $clock = null,
        private int $refreshAfter = 3600,
        private int $retryAfter = 60,
    ) {
        $this->cache = $cache === null ? null : new RateCache($cache);
    }

    /**
     * Rate of one currency for a day. Without a date: today in Moldova.
     *
     * @throws BnmUnavailable BNM cannot be reached and there is no recent rate in the cache
     * @throws RatesNotPublished
     * @throws UnknownCurrency
     */
    public function rate(string $currency, ?DateTimeInterface $date = null): Rate
    {
        return $this->sheet($date)->rate($currency);
    }

    /**
     * All rates for a day. Without a date: today in Moldova.
     *
     * @throws BnmUnavailable
     * @throws RatesNotPublished
     */
    public function sheet(?DateTimeInterface $date = null): RateSheet
    {
        $day = $date === null ? $this->today() : Day::of($date);
        $cached = $this->cache?->get($day);

        if ($cached !== null && $this->isFresh($cached['sheet'], $cached['fetchedAt'], $day)) {
            return $cached['sheet'];
        }

        try {
            $sheet = $this->fetch($day);
        } catch (BnmUnavailable $exception) {
            return $this->lastKnown($day) ?? throw $exception;
        }

        $this->cache?->put($day, $sheet, $this->now()->getTimestamp());

        return $sheet;
    }

    /** @throws BnmUnavailable|RatesNotPublished */
    private function fetch(DateTimeImmutable $day): RateSheet
    {
        if ($this->cache?->failedRecently() === true) {
            throw new BnmUnavailable("BNM failed less than {$this->retryAfter} seconds ago.");
        }

        try {
            return $this->ratesInForce($day);
        } catch (BnmUnavailable $exception) {
            $this->cache?->rememberFailure($this->retryAfter);

            throw $exception;
        }
    }

    /** @throws BnmUnavailable|RatesNotPublished */
    private function ratesInForce(DateTimeImmutable $day): RateSheet
    {
        if ($day > $this->today()) {
            $sheet = $this->client->fetch($day);

            // An earlier rate says nothing about the future, so only an exact match is good enough.
            return $sheet !== null && $sheet->date == $day ? $sheet : throw new RatesNotPublished($day);
        }

        for ($back = 0; $back <= self::MAX_AGE_DAYS; $back++) {
            $sheet = $this->client->fetch($day->modify("-{$back} days"));

            if ($sheet !== null) {
                return $this->isRecent($sheet, $day)
                    ? $sheet
                    : throw new BnmUnavailable('BNM answered with rates of a wrong day.');
            }
        }

        throw new RatesNotPublished($day);
    }

    private function lastKnown(DateTimeImmutable $day): ?RateSheet
    {
        if ($day > $this->today()) {
            return null;
        }

        for ($back = 0; $back <= self::MAX_AGE_DAYS; $back++) {
            $cached = $this->cache?->get($day->modify("-{$back} days"));

            if ($cached !== null && $this->isRecent($cached['sheet'], $day)) {
                return $cached['sheet']->asStale();
            }
        }

        return null;
    }

    private function isRecent(RateSheet $sheet, DateTimeImmutable $day): bool
    {
        return $sheet->date <= $day && $sheet->date >= $day->modify('-'.self::MAX_AGE_DAYS.' days');
    }

    /** Rates set for the day itself do not change, and a day that is over gets no new ones. */
    private function isFresh(RateSheet $sheet, int $fetchedAt, DateTimeImmutable $day): bool
    {
        return $sheet->date == $day
            || $fetchedAt >= $day->modify('+1 day')->getTimestamp()
            || $this->now()->getTimestamp() - $fetchedAt < $this->refreshAfter;
    }

    private function today(): DateTimeImmutable
    {
        return Day::inMoldova($this->now());
    }

    private function now(): DateTimeImmutable
    {
        return $this->clock?->now() ?? new DateTimeImmutable;
    }
}
