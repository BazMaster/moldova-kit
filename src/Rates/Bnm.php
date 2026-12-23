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
 * BNM itself answers for weekends and holidays, with the rate that is in force on that day.
 * When BNM gives no answer you get the last known rate, and isStale is true.
 * Without a cache every call asks BNM, and there is no last known rate.
 */
final readonly class Bnm
{
    /** The last known rate is not used when it is older than this. */
    private const int MAX_AGE_DAYS = 10;

    private ?RateCache $cache;

    /** @param int $retryAfter seconds to wait after a failure before asking for the same day again */
    public function __construct(
        private BnmClient $client,
        ?CacheInterface $cache = null,
        private ?ClockInterface $clock = null,
        private int $retryAfter = 60,
    ) {
        $this->cache = $cache === null ? null : new RateCache($cache);
    }

    /**
     * Rate of one currency for a day. Without a date: today in Moldova.
     *
     * Only the calendar day of $date matters, as it is written in its own time zone.
     *
     * @throws BnmUnavailable BNM gives no answer and there is no recent rate in the cache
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

        // BNM publishes a rate before its day begins and does not change it later, so a saved one stays right.
        $saved = $this->cache?->get($day);

        if ($saved !== null) {
            return $saved;
        }

        try {
            $sheet = $this->fetch($day);
        } catch (BnmUnavailable|RatesNotPublished $exception) {
            $lastKnown = $this->lastKnown($day);

            if ($lastKnown !== null && $exception instanceof RatesNotPublished) {
                $this->cache?->rememberFailure($day, $this->retryAfter);
            }

            return $lastKnown ?? throw $exception;
        }

        $this->cache?->put($sheet);

        return $sheet;
    }

    /** @throws BnmUnavailable|RatesNotPublished */
    private function fetch(DateTimeImmutable $day): RateSheet
    {
        if ($this->cache?->failedRecently($day) === true) {
            throw new BnmUnavailable("BNM failed less than {$this->retryAfter} seconds ago.");
        }

        try {
            return $this->client->fetch($day);
        } catch (BnmUnavailable $exception) {
            $this->cache?->rememberFailure($day, $this->retryAfter);

            throw $exception;
        }
    }

    private function lastKnown(DateTimeImmutable $day): ?RateSheet
    {
        // An earlier rate says nothing about the future.
        if ($day > $this->today()) {
            return null;
        }

        for ($back = 1; $back <= self::MAX_AGE_DAYS; $back++) {
            $saved = $this->cache?->get($day->modify("-{$back} days"));

            if ($saved !== null) {
                return $saved->asStale();
            }
        }

        return null;
    }

    private function today(): DateTimeImmutable
    {
        return Day::inMoldova($this->clock?->now() ?? new DateTimeImmutable);
    }
}
