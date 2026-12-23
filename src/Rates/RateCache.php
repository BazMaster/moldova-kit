<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Rates;

use DateTimeImmutable;
use InvalidArgumentException;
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

    /** Returns null when there is no entry or the entry is damaged. */
    public function get(DateTimeImmutable $day): ?RateSheet
    {
        $entry = $this->cache->get(self::key($day));

        if (! is_array($entry) || $entry === []) {
            return null;
        }

        $rates = [];

        foreach ($entry as $currency => $rate) {
            [$nominal, $value] = is_array($rate) ? [$rate['nominal'] ?? null, $rate['value'] ?? null] : [null, null];

            if (! is_string($currency) || ! is_int($nominal) || ! is_string($value)) {
                return null;
            }

            try {
                $rates[$currency] = new Rate($currency, $nominal, $value, $day);
            } catch (InvalidArgumentException) {
                return null;
            }
        }

        return new RateSheet($day, $rates);
    }

    public function put(RateSheet $sheet): void
    {
        $this->cache->set(self::key($sheet->date), array_map(
            fn (Rate $rate): array => ['nominal' => $rate->nominal, 'value' => $rate->value],
            $sheet->rates,
        ), self::KEEP_SECONDS);
    }

    public function rememberFailure(DateTimeImmutable $day, int $seconds): void
    {
        $this->cache->set(self::key($day).'.failed', true, $seconds);
    }

    public function failedRecently(DateTimeImmutable $day): bool
    {
        return $this->cache->get(self::key($day).'.failed') === true;
    }

    private static function key(DateTimeImmutable $day): string
    {
        return self::PREFIX.$day->format('Ymd');
    }
}
