<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Laravel\Facades;

use BazMaster\MoldovaKit\Rates\Bnm as BnmRates;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \BazMaster\MoldovaKit\Rates\Rate rate(string $currency, ?\DateTimeInterface $date = null)
 * @method static \BazMaster\MoldovaKit\Rates\RateSheet sheet(?\DateTimeInterface $date = null)
 *
 * @see BnmRates
 */
final class Bnm extends Facade
{
    /** The clock moves on, so take a new object every time instead of keeping the first one. */
    protected static $cached = false;

    protected static function getFacadeAccessor(): string
    {
        return BnmRates::class;
    }
}
