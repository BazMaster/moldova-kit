<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Tests\Rates;

use BazMaster\MoldovaKit\Rates\Rate;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RateTest extends TestCase
{
    public function test_json_keeps_the_decimal_and_the_local_date(): void
    {
        $day = new DateTimeImmutable('2026-12-22T00:15:00+02:00');
        foreach ([false, true] as $stale) {
            $rate = new Rate('JPY', 100, '11.2300', $day, $stale);
            $json = json_encode($rate, JSON_THROW_ON_ERROR);

            self::assertSame([
                'currency' => 'JPY',
                'nominal' => 100,
                'value' => '11.2300',
                'date' => '2026-12-22',
                'isStale' => $stale,
            ], json_decode($json, true, flags: JSON_THROW_ON_ERROR));
        }
    }

    public function test_it_respects_the_nominal(): void
    {
        $yen = new Rate('JPY', 100, '11.2345', new DateTimeImmutable('2026-12-22'));

        self::assertSame('0.11234500', $yen->perUnit());
        self::assertSame('112.35', $yen->toMdl(1000));
        self::assertSame('1000.00', $yen->fromMdl('112.345'));
    }

    public function test_it_rounds_half_up_and_only_once(): void
    {
        $euro = new Rate('EUR', 1, '20.1050', new DateTimeImmutable('2026-12-22'));

        self::assertSame('20.11', $euro->toMdl('1'));
        self::assertSame('-20.11', $euro->toMdl('-1'));
        self::assertSame('20.105', $euro->toMdl('1', 3));
        self::assertSame('4.97', $euro->fromMdl('100'));
        self::assertSame('0.67', (new Rate('USD', 1, '3.0000', new DateTimeImmutable('2026-12-22')))->fromMdl('2'));
    }

    public function test_large_amounts_stay_exact(): void
    {
        $euro = new Rate('EUR', 1, '20.1050', new DateTimeImmutable('2026-12-22'));

        self::assertSame('2010499999999999999.80', $euro->toMdl('99999999999999999.99'));
    }

    #[DataProvider('badAmounts')]
    public function test_it_rejects_amounts_that_are_not_plain_decimals(string $amount): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new Rate('EUR', 1, '20.1050', new DateTimeImmutable('2026-12-22')))->toMdl($amount);
    }

    /** @return iterable<array{string}> */
    public static function badAmounts(): iterable
    {
        yield [''];
        yield ['1,50'];
        yield ['1 000'];
        yield ['1e3'];
        yield ['+1'];
        yield ['.5'];
        yield ['5.'];
        yield ["1\n"];
    }
}
