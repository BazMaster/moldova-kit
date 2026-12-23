<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Tests\Rates;

use BazMaster\MoldovaKit\Rates\Bnm;
use BazMaster\MoldovaKit\Rates\BnmClient;
use BazMaster\MoldovaKit\Rates\BnmUnavailable;
use BazMaster\MoldovaKit\Rates\RatesNotPublished;
use BazMaster\MoldovaKit\Rates\UnknownCurrency;
use DateTimeImmutable;
use DateTimeZone;
use GuzzleHttp\Psr7\HttpFactory;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BnmTest extends TestCase
{
    private const string TODAY_KEY = 'moldova_kit.bnm.v1.20261222';

    private FakeBnm $service;

    private FrozenClock $clock;

    private Repository $cache;

    private Bnm $bnm;

    protected function setUp(): void
    {
        $this->service = new FakeBnm(['22.12.2026' => FakeBnm::euro('22.12.2026', '20.2200')]);
        $this->clock = new FrozenClock('2026-12-22 10:00');
        $this->cache = new Repository(new ArrayStore);
        $this->bnm = new Bnm(new BnmClient($this->service, new HttpFactory), $this->cache, $this->clock);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
    }

    public function test_it_gives_the_rate_of_a_day(): void
    {
        $rate = $this->bnm->rate('eur', new DateTimeImmutable('2026-12-22'));

        self::assertSame('EUR', $rate->currency);
        self::assertSame('20.2200', $rate->value);
        self::assertSame('2026-12-22', $rate->date->format('Y-m-d'));
        self::assertFalse($rate->isStale);
    }

    public function test_today_is_the_day_in_moldova_and_not_on_the_server(): void
    {
        // 22:30 UTC on 21 December.
        $this->clock->set('2026-12-22 00:30');

        self::assertSame('20.2200', $this->bnm->rate('EUR')->value);
    }

    public function test_the_day_of_the_caller_is_used_as_written(): void
    {
        $this->bnm->rate('EUR', new DateTimeImmutable('2026-12-22 23:59', new DateTimeZone('America/New_York')));

        self::assertSame(['22.12.2026'], $this->service->asked);
    }

    public function test_a_day_is_asked_only_once(): void
    {
        $first = $this->bnm->sheet();
        $second = $this->bnm->sheet();

        self::assertEquals($first, $second);
        self::assertFalse($second->isStale);
        self::assertCount(1, $this->service->asked);
    }

    public function test_it_marks_the_last_known_rate_as_stale_when_bnm_is_down(): void
    {
        $this->bnm->rate('EUR');

        $this->clock->set('2026-12-24 10:00');
        $this->service->isDown = true;
        $sheet = $this->bnm->sheet();

        self::assertTrue($sheet->isStale);
        self::assertTrue($sheet->rate('EUR')->isStale);
        self::assertSame('20.2200', $sheet->rate('EUR')->value);
        self::assertSame('2026-12-22', $sheet->rate('EUR')->date->format('Y-m-d'));
    }

    public function test_a_missing_answer_for_today_also_gives_the_last_known_rate(): void
    {
        $this->bnm->rate('EUR');
        $this->clock->set('2026-12-23 10:00');

        self::assertTrue($this->bnm->rate('EUR')->isStale);
        self::assertTrue($this->bnm->rate('EUR')->isStale);
        self::assertSame(['22.12.2026', '23.12.2026'], $this->service->asked, 'BNM is not asked on every call.');
    }

    public function test_a_stale_rate_is_replaced_when_bnm_is_back(): void
    {
        $this->bnm->rate('EUR');
        $this->clock->set('2026-12-23 10:00');
        $this->service->isDown = true;
        $this->bnm->rate('EUR');

        $this->service->isDown = false;
        $this->service->answers['23.12.2026'] = FakeBnm::euro('23.12.2026', '20.2300');
        self::assertTrue($this->bnm->rate('EUR')->isStale, 'For a minute BNM is not asked again.');

        // The array cache reads the clock of Laravel.
        Carbon::setTestNow(Carbon::now()->addSeconds(61));
        $rate = $this->bnm->rate('EUR');
        self::assertFalse($rate->isStale);
        self::assertSame('20.2300', $rate->value);
    }

    public function test_the_last_known_rate_can_be_ten_days_old_but_not_more(): void
    {
        $this->bnm->rate('EUR');
        $this->service->isDown = true;

        // The cache itself must keep the entry for so long.
        Carbon::setTestNow(Carbon::now()->addDays(10));
        $this->clock->set('2027-01-01 10:00');
        self::assertSame('20.2200', $this->bnm->rate('EUR')->value);

        $this->clock->set('2027-01-02 10:00');
        $this->expectException(BnmUnavailable::class);
        $this->bnm->rate('EUR');
    }

    public function test_without_a_known_rate_it_says_that_bnm_is_unavailable(): void
    {
        $this->service->isDown = true;

        $this->expectException(BnmUnavailable::class);
        $this->bnm->rate('EUR');
    }

    public function test_after_a_failure_the_same_day_is_not_asked_at_once(): void
    {
        $this->service->isDown = true;

        for ($i = 0; $i < 3; $i++) {
            try {
                $this->bnm->rate('EUR');
                self::fail('An exception was expected.');
            } catch (BnmUnavailable) {
            }
        }

        self::assertCount(1, $this->service->asked);
    }

    public function test_a_bad_answer_for_one_day_does_not_block_other_days(): void
    {
        $this->service->answers['01.01.1990'] = 'broken';

        try {
            $this->bnm->rate('EUR', new DateTimeImmutable('1990-01-01'));
            self::fail('An exception was expected.');
        } catch (BnmUnavailable) {
        }

        self::assertSame('20.2200', $this->bnm->rate('EUR')->value);
    }

    public function test_the_future_has_no_rate_until_bnm_publishes_it(): void
    {
        $this->bnm->rate('EUR');
        $this->service->answers['23.12.2026'] = FakeBnm::euro('23.12.2026', '20.2300');

        self::assertSame('20.2300', $this->bnm->rate('EUR', new DateTimeImmutable('2026-12-23'))->value);

        $this->expectException(RatesNotPublished::class);
        $this->bnm->rate('EUR', new DateTimeImmutable('2026-12-24'));
    }

    public function test_an_outage_does_not_give_an_old_rate_for_the_future(): void
    {
        $this->bnm->rate('EUR');
        $this->service->isDown = true;

        $this->expectException(BnmUnavailable::class);
        $this->bnm->rate('EUR', new DateTimeImmutable('2026-12-23'));
    }

    public function test_an_unknown_currency_is_not_a_failure_of_bnm(): void
    {
        $this->expectException(UnknownCurrency::class);

        $this->bnm->rate('XXX');
    }

    public function test_it_works_without_a_cache(): void
    {
        $bnm = new Bnm(new BnmClient($this->service, new HttpFactory), clock: $this->clock);

        self::assertSame('20.2200', $bnm->rate('EUR')->value);

        $this->service->isDown = true;
        $this->expectException(BnmUnavailable::class);
        $bnm->rate('EUR');
    }

    #[DataProvider('damagedEntries')]
    public function test_a_damaged_cache_entry_is_ignored(mixed $entry): void
    {
        $this->cache->put(self::TODAY_KEY, $entry);

        self::assertSame('20.2200', $this->bnm->rate('EUR')->value);
    }

    /** @return iterable<string, array{mixed}> */
    public static function damagedEntries(): iterable
    {
        yield 'text' => ['damaged'];
        yield 'no rates' => [[]];
        yield 'rate is text' => [['EUR' => 'damaged']];
        yield 'nominal is text' => [['EUR' => ['nominal' => '1', 'value' => '19.0000']]];
        yield 'zero nominal' => [['EUR' => ['nominal' => 0, 'value' => '19.0000']]];
        yield 'zero value' => [['EUR' => ['nominal' => 1, 'value' => '0']]];
        yield 'negative value' => [['EUR' => ['nominal' => 1, 'value' => '-19.0000']]];
    }
}
