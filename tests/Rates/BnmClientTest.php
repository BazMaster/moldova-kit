<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Tests\Rates;

use BazMaster\MoldovaKit\Rates\BnmClient;
use BazMaster\MoldovaKit\Rates\BnmUnavailable;
use BazMaster\MoldovaKit\Rates\RateSheet;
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
    public function test_an_answer_without_rates_is_not_an_error(): void
    {
        self::assertNull($this->fetch(new Response(200, [], FakeBnm::xml('22.12.2026', ''))));
    }

    #[TestWith([404])]
    #[TestWith([503])]
    public function test_an_http_error_means_unavailable(int $status): void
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

    private function fetch(Response $response): ?RateSheet
    {
        $http = new Client(['handler' => new MockHandler([$response])]);

        return (new BnmClient($http, new HttpFactory))->fetch(new DateTimeImmutable('2026-12-22'));
    }
}
