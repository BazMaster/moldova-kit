<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Testing;

use BazMaster\MoldovaKit\Banking\CheckDigits;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Invented values for tests, seeders and demos. The same seed always gives the same values.
 *
 * WARNING: a generated phone number can belong to a real person by chance, because the national plan
 * reserves no numbers for examples. Never call it or send messages to it.
 * IDNP, IDNO and IBAN use a year and a bank code that should not exist, but do not treat that as a promise.
 */
final readonly class FakeData
{
    /** Numbers are issued with the last three digits of the year. 900 means 1900 or 2900. */
    private const string IMPOSSIBLE_YEAR = '900';

    private const string INVENTED_BANK = 'XX';

    private Randomizer $random;

    public function __construct(?int $seed = null)
    {
        $this->random = $seed === null ? new Randomizer : new Randomizer(new Mt19937($seed));
    }

    public function idnp(): string
    {
        return '2'.self::IMPOSSIBLE_YEAR.$this->digits(9);
    }

    public function idno(): string
    {
        return '1'.self::IMPOSSIBLE_YEAR.$this->digits(9);
    }

    public function iban(): string
    {
        $bban = self::INVENTED_BANK.$this->digits(18);

        return 'MD'.CheckDigits::calculate('MD', $bban).$bban;
    }

    public function mobile(): string
    {
        return '+37360'.$this->digits(6);
    }

    /** A number with the code of Chișinău. */
    public function landline(): string
    {
        return '+37322'.$this->digits(6);
    }

    /** @param int<1, max> $count */
    private function digits(int $count): string
    {
        return $this->random->getBytesFromString('0123456789', $count);
    }
}
