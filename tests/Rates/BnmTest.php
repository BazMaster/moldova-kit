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
use PHPUnit\Framework\TestCase;

/** 18.12.2026 is a Friday, 20.12.2026 a Sunday. */
final class BnmTest extends TestCase
{
    private FakeBnm $service;

    private FrozenClock $clock;

    private Repository $cache;

    private Bnm $bnm;

    protected function setUp(): void
    {
        $this->service = new FakeBnm([
            '18.12.2026' => FakeBnm::euro('18.12.2026', '20.1800'),
            '22.12.2026' => FakeBnm::euro('22.12.2026', '20.2200'),
        ]);
        $this->clock = new FrozenClock('2026-12-22 10:00');
        $this->cache = new Repository(new ArrayStore);
        $this->bnm = new Bnm(new BnmClient($this->service, new HttpFactory), $this->cache, $this->clock);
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

    public function test_a_weekend_gets_the_rate_that_is_still_in_force(): void
    {
        $rate = $this->bnm->rate('EUR', new DateTimeImmutable('2026-12-20'));

        self::assertSame('20.1800', $rate->value);
        self::assertSame('2026-12-18', $rate->date->format('Y-m-d'));
        self::assertFalse($rate->isStale);
    }

    public function test_a_known_day_is_asked_only_once(): void
    {
        $this->bnm->rate('EUR', new DateTimeImmutable('2026-12-22'));
        $this->bnm->rate('EUR', new DateTimeImmutable('2026-12-20'));
        $asked = count($this->service->asked);

        $this->clock->set('2026-12-29 10:00');
        $this->bnm->rate('EUR', new DateTimeImmutable('2026-12-22'));
        $this->bnm->rate('EUR', new DateTimeImmutable('2026-12-20'));

        self::assertCount($asked, $this->service->asked);
    }

    public function test_a_day_that_may_still_get_rates_is_asked_again_later(): void
    {
        unset($this->service->answers['22.12.2026']);
        self::assertSame('20.1800', $this->bnm->rate('EUR')->value);

        $this->service->answers['22.12.2026'] = FakeBnm::euro('22.12.2026', '20.2200');
        self::assertSame('20.1800', $this->bnm->rate('EUR')->value, 'Within an hour the cache answers.');

        $this->clock->set('2026-12-22 11:01');
        self::assertSame('20.2200', $this->bnm->rate('EUR')->value);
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

    public function test_a_rate_that_is_too_old_is_not_used(): void
    {
        $this->bnm->rate('EUR');

        $this->clock->set('2027-01-02 10:00');
        $this->service->isDown = true;

        $this->expectException(BnmUnavailable::class);
        $this->bnm->rate('EUR');
    }

    public function test_without_a_known_rate_it_says_that_bnm_is_unavailable(): void
    {
        $this->service->isDown = true;

        $this->expectException(BnmUnavailable::class);
        $this->bnm->rate('EUR');
    }

    public function test_it_leaves_bnm_alone_for_a_while_after_a_failure(): void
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

    public function test_the_future_has_no_rate_unless_bnm_has_published_it(): void
    {
        $this->service->answers['23.12.2026'] = FakeBnm::euro('23.12.2026', '20.2300');
        self::assertSame('20.2300', $this->bnm->rate('EUR', new DateTimeImmutable('2026-12-23'))->value);

        $this->service->answers['24.12.2026'] = FakeBnm::euro('22.12.2026', '20.2200');
        $this->expectException(RatesNotPublished::class);
        $this->bnm->rate('EUR', new DateTimeImmutable('2026-12-24'));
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

    public function test_a_damaged_cache_entry_is_ignored(): void
    {
        $this->cache->put('moldova_kit.bnm.v1.20261222', [
            'date' => '22.12.2026', 'fetched_at' => 1, 'rates' => ['EUR' => 'damaged'],
        ]);

        self::assertSame('20.2200', $this->bnm->rate('EUR')->value);
    }
}
