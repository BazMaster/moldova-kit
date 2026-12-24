<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Tests\Laravel;

use BazMaster\MoldovaKit\Laravel\Facades\Bnm;
use BazMaster\MoldovaKit\Laravel\MoldovaKitServiceProvider;
use BazMaster\MoldovaKit\Rates\BnmClient;
use BazMaster\MoldovaKit\Tests\Rates\FakeBnm;
use GuzzleHttp\Psr7\HttpFactory;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Artisan;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class RatesCommandTest extends TestCase
{
    private FakeBnm $service;

    protected function getPackageProviders($app): array
    {
        return [MoldovaKitServiceProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Already 22 December in Moldova, still 21 December in UTC.
        $this->travelTo('2026-12-21 22:30:00');
        $this->service = new FakeBnm([
            '21.12.2026' => FakeBnm::euro('21.12.2026', '20.1100'),
            '22.12.2026' => FakeBnm::xml(
                '22.12.2026',
                FakeBnm::entry('EUR', '1', '20.2200').FakeBnm::entry('USD', '1', '17.3300'),
            ),
        ]);
        App::instance(BnmClient::class, new BnmClient($this->service, new HttpFactory));
    }

    public function test_it_loads_the_rates_of_today_into_the_cache(): void
    {
        self::assertSame([0, 'Rates for 2026-12-22: 2 currencies.'], self::runCommand());

        // The visitor gets the rate without a request to BNM.
        self::assertSame('20.2200', Bnm::rate('EUR')->value);
        self::assertSame(['22.12.2026'], $this->service->asked);
    }

    public function test_it_loads_the_rates_of_another_day(): void
    {
        self::assertSame([0, 'Rates for 2026-12-21: 1 currencies.'], self::runCommand('2026-12-21'));
        self::assertSame(['21.12.2026'], $this->service->asked);
    }

    public function test_no_answer_is_a_failure(): void
    {
        $this->service->isDown = true;

        self::assertSame([1, 'The rates were not loaded. BNM could not be reached.'], self::runCommand());
    }

    public function test_a_day_without_rates_is_a_failure(): void
    {
        self::assertSame(
            [1, 'The rates were not loaded. BNM has no published rates for 2026-12-28.'],
            self::runCommand('2026-12-28'),
        );
    }

    #[DataProvider('staleDays')]
    public function test_stale_rates_are_a_failure(?string $date, string $day): void
    {
        self::runCommand('2026-12-21');
        $this->service->isDown = true;

        self::assertSame(
            [1, "The rates were not loaded: BNM gave no rates for {$day}. The last known rates are for 2026-12-21."],
            self::runCommand($date),
        );
    }

    /** @return iterable<string, array{?string, string}> */
    public static function staleDays(): iterable
    {
        yield 'today' => [null, 'today'];
        yield 'given day' => ['2026-12-22', '2026-12-22'];
    }

    #[DataProvider('wrongDates')]
    public function test_a_wrong_date_is_explained_and_bnm_is_not_asked(string $date): void
    {
        self::assertSame(
            [2, 'The date must be a real day written as YYYY-MM-DD, for example 2026-12-22.'],
            self::runCommand($date),
        );
        self::assertSame([], $this->service->asked);
    }

    /** @return iterable<string, array{string}> */
    public static function wrongDates(): iterable
    {
        yield 'no such day' => ['2026-02-30'];
        yield 'another format' => ['22.12.2026'];
        yield 'short' => ['2026-1-2'];
        yield 'with time' => ['2026-12-22 10:00'];
        yield 'word' => ['tomorrow'];
        yield 'empty' => [''];
    }

    /** @return array{int, string} exit code and output */
    private static function runCommand(?string $date = null): array
    {
        $code = Artisan::call('moldova-kit:rates', $date === null ? [] : ['date' => $date]);

        return [$code, trim(Artisan::output())];
    }
}
