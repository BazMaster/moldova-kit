<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Rates;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use DateTimeImmutable;
use InvalidArgumentException;
use JsonSerializable;

/**
 * Official rate of one currency: $value lei for $nominal units. For example 100 JPY = 11.0000 MDL.
 *
 * All amounts are decimal strings. Floats are not used anywhere, because they lose bani.
 */
final readonly class Rate implements JsonSerializable
{
    /** BNM gives 4 decimals and nominals up to 1000, so 8 decimals keep the rate of one unit exact. */
    private const int PER_UNIT_SCALE = 8;

    /**
     * @param  string  $value  lei for $nominal units
     * @param  DateTimeImmutable  $date  the day of the rate; for a stale rate it is earlier than the day you asked for
     * @param  bool  $isStale  true when BNM gave no answer and this is the last known rate from the cache
     *
     * @throws InvalidArgumentException when the parts cannot be a rate
     */
    public function __construct(
        public string $currency,
        public int $nominal,
        public string $value,
        public DateTimeImmutable $date,
        public bool $isStale = false,
    ) {
        $isValid = preg_match('/^[A-Z]{3}$/D', $currency) === 1
            && $nominal > 0
            && preg_match('/^\d{1,9}(\.\d{1,10})?$/D', $value) === 1
            && trim($value, '0.') !== '';

        if (! $isValid) {
            throw new InvalidArgumentException('A rate needs a currency code, a nominal and a value above zero.');
        }
    }

    /** @return array{currency: string, nominal: int, value: string, date: string, isStale: bool} */
    public function jsonSerialize(): array
    {
        return [
            'currency' => $this->currency,
            'nominal' => $this->nominal,
            'value' => $this->value,
            'date' => $this->date->format('Y-m-d'),
            'isStale' => $this->isStale,
        ];
    }

    /** Lei for one unit of the currency, with 8 decimals. */
    public function perUnit(): string
    {
        return $this->toMdl('1', self::PER_UNIT_SCALE);
    }

    /**
     * Converts an amount of this currency to lei. Rounds once, half up.
     *
     * @param  int<0, max>  $scale  number of decimals
     */
    public function toMdl(string|int $amount, int $scale = 2): string
    {
        return (string) self::decimal($amount)
            ->multipliedBy($this->value)
            ->dividedBy($this->nominal, $scale, RoundingMode::HalfUp);
    }

    /**
     * Converts an amount of lei to this currency. Rounds once, half up.
     *
     * @param  int<0, max>  $scale  number of decimals
     */
    public function fromMdl(string|int $amount, int $scale = 2): string
    {
        return (string) self::decimal($amount)
            ->multipliedBy($this->nominal)
            ->dividedBy($this->value, $scale, RoundingMode::HalfUp);
    }

    private static function decimal(string|int $amount): BigDecimal
    {
        if (preg_match('/^-?\d+(\.\d+)?$/D', (string) $amount) !== 1) {
            throw new InvalidArgumentException('An amount must be a plain decimal number such as "1250.50".');
        }

        return BigDecimal::of($amount);
    }
}
