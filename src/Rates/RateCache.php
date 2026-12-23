<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Rates;

use DateTimeImmutable;
use Psr\SimpleCache\CacheInterface;

/**
 * Keeps answers of BNM as plain arrays, so any PSR-16 cache can store them without unserializing objects.
 *
 * @internal
 */
final readonly class RateCache
{
    private const string PREFIX = 'moldova_kit.bnm.v1.';

    private const int KEEP_SECONDS = 30 * 24 * 60 * 60;

    public function __construct(private CacheInterface $cache) {}

    /** @return array{sheet: RateSheet, fetchedAt: int}|null */
    public function get(DateTimeImmutable $day): ?array
    {
        $entry = $this->cache->get(self::key($day));

        if (! is_array($entry) || ! is_string($entry['date'] ?? null) || ! is_int($entry['fetched_at'] ?? null)) {
            return null;
        }

        $date = Day::fromBnm($entry['date']);

        if ($date === null || ! is_array($entry['rates'] ?? null)) {
            return null;
        }

        $rates = [];

        foreach ($entry['rates'] as $currency => $rate) {
            if (! is_string($currency) || ! is_array($rate)) {
                return null;
            }

            [$nominal, $value] = [$rate['nominal'] ?? null, $rate['value'] ?? null];

            if (! is_int($nominal) || ! is_string($value) || ! is_numeric($value)) {
                return null;
            }

            $rates[$currency] = new Rate($currency, $nominal, $value, $date);
        }

        return ['sheet' => new RateSheet($date, $rates), 'fetchedAt' => $entry['fetched_at']];
    }

    public function put(DateTimeImmutable $day, RateSheet $sheet, int $fetchedAt): void
    {
        $this->cache->set(self::key($day), [
            'date' => $sheet->date->format('d.m.Y'),
            'fetched_at' => $fetchedAt,
            'rates' => array_map(
                fn (Rate $rate): array => ['nominal' => $rate->nominal, 'value' => $rate->value],
                $sheet->rates,
            ),
        ], self::KEEP_SECONDS);
    }

    public function rememberFailure(int $seconds): void
    {
        $this->cache->set(self::PREFIX.'down', true, $seconds);
    }

    public function failedRecently(): bool
    {
        return $this->cache->get(self::PREFIX.'down') === true;
    }

    private static function key(DateTimeImmutable $day): string
    {
        return self::PREFIX.$day->format('Ymd');
    }
}
