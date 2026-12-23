<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Tests\Rates;

use BazMaster\MoldovaKit\Rates\BnmClient;
use BazMaster\MoldovaKit\Rates\BnmUnavailable;
use BazMaster\MoldovaKit\Rates\RateSheet;
use BazMaster\MoldovaKit\Rates\RatesNotPublished;
use DateTimeImmutable;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class BnmClientTest extends TestCase
{
    /** The file is a real answer of BNM, saved on 23 December 2026. */
    public function test_it_reads_a_real_answer(): void
    {
        $sheet = $this->fetch(new Response(200, [], (string) file_get_contents(__DIR__.'/fixtures/bnm-2026-12-22.xml')));

        self::assertCount(40, $sheet->rates);
        self::assertSame('2026-12-22', $sheet->date->format('Y-m-d'));
        self::assertSame('20.0782', $sheet->rate('EUR')->value);
        self::assertSame(100, $sheet->rate('JPY')->nominal);
        self::assertSame('0.11610600', $sheet->rate('JPY')->perUnit());
    }

    public function test_404_means_that_there_are_no_rates_for_the_day(): void
    {
        $this->expectException(RatesNotPublished::class);

        $this->fetch(new Response(404));
    }

    #[TestWith([302])]
    #[TestWith([403])]
    #[TestWith([503])]
    public function test_another_status_means_unavailable(int $status): void
    {
        $this->expectException(BnmUnavailable::class);

        $this->fetch(new Response($status, [], FakeBnm::euro('22.12.2026', '20.0000')));
    }

    #[DataProvider('brokenAnswers')]
    public function test_a_broken_answer_is_rejected_as_a_whole(string $body): void
    {
        $this->expectException(BnmUnavailable::class);

        $this->fetch(new Response(200, [], $body));
    }

    /** @return iterable<string, array{string}> */
    public static function brokenAnswers(): iterable
    {
        $good = FakeBnm::entry('EUR', '1', '20.0000');

        yield 'empty body' => [''];
        yield 'no entries' => [FakeBnm::xml('22.12.2026', '')];
        yield 'rates of the next day' => [FakeBnm::xml('23.12.2026', $good)];
        yield 'rates of another year' => [FakeBnm::xml('22.12.2025', $good)];
        yield 'web page' => ['<!DOCTYPE html><html><body>Maintenance</body></html>'];
        yield 'cut in the middle' => [substr(FakeBnm::euro('22.12.2026', '20.0000'), 0, 150)];
        yield 'no date' => [FakeBnm::xml('', $good)];
        yield 'impossible date' => [FakeBnm::xml('31.02.2026', $good)];
        yield 'zero nominal' => [FakeBnm::xml('22.12.2026', $good.FakeBnm::entry('USD', '0', '17.0000'))];
        yield 'zero rate' => [FakeBnm::xml('22.12.2026', $good.FakeBnm::entry('USD', '1', '0.0000'))];
        yield 'negative rate' => [FakeBnm::xml('22.12.2026', $good.FakeBnm::entry('USD', '1', '-17.0000'))];
        yield 'decimal comma' => [FakeBnm::xml('22.12.2026', $good.FakeBnm::entry('USD', '1', '17,0000'))];
        yield 'the same currency twice' => [FakeBnm::xml('22.12.2026', $good.FakeBnm::entry('EUR', '1', '99.0000'))];
        yield 'short code' => [FakeBnm::xml('22.12.2026', $good.FakeBnm::entry('US', '1', '17.0000'))];
        yield 'long code' => [FakeBnm::xml('22.12.2026', $good.FakeBnm::entry('USDX', '1', '17.0000'))];
        yield 'no code' => [FakeBnm::xml('22.12.2026', $good.FakeBnm::entry('', '1', '17.0000'))];
    }

    private function fetch(Response $response): RateSheet
    {
        $http = new Client(['handler' => new MockHandler([$response])]);

        return (new BnmClient($http, new HttpFactory))->fetch(new DateTimeImmutable('2026-12-22'));
    }
}
