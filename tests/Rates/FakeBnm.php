<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Tests\Rates;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/** Plays the service of BNM with invented rates. */
final class FakeBnm implements ClientInterface
{
    public bool $isDown = false;

    /** @var list<string> dates that were asked for */
    public array $asked = [];

    /** @param array<string, string> $answers XML by requested date; other dates get 404, as from the real service */
    public function __construct(public array $answers = []) {}

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        parse_str($request->getUri()->getQuery(), $query);
        $date = is_string($query['date'] ?? null) ? $query['date'] : '';
        $this->asked[] = $date;

        if ($this->isDown) {
            throw new ConnectException('Connection timed out', $request);
        }

        return isset($this->answers[$date]) ? new Response(200, [], $this->answers[$date]) : new Response(404);
    }

    public static function euro(string $date, string $value): string
    {
        return self::xml($date, self::entry('EUR', '1', $value));
    }

    public static function entry(string $code, string $nominal, string $value): string
    {
        return "<Valute ID=\"1\"><NumCode>000</NumCode><CharCode>{$code}</CharCode>"
            ."<Nominal>{$nominal}</Nominal><Name>Invented</Name><Value>{$value}</Value></Valute>";
    }

    public static function xml(string $date, string $entries): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            ."<ValCurs Date=\"{$date}\" name=\"Official exchange rate\">{$entries}</ValCurs>";
    }
}
