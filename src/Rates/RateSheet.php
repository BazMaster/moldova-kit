<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Rates;

use DateTimeImmutable;

/** All rates that BNM set for one day. */
final readonly class RateSheet
{
    /** @param array<string, Rate> $rates by currency code */
    public function __construct(
        public DateTimeImmutable $date,
        public array $rates,
        public bool $isStale = false,
    ) {}

    /** @throws UnknownCurrency */
    public function rate(string $currency): Rate
    {
        return $this->rates[strtoupper($currency)] ?? throw new UnknownCurrency($currency, $this->date);
    }

    public function asStale(): self
    {
        $rates = array_map(
            fn (Rate $rate): Rate => new Rate($rate->currency, $rate->nominal, $rate->value, $rate->date, true),
            $this->rates,
        );

        return new self($this->date, $rates, true);
    }
}
