<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Rates;

use DateTimeInterface;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;

/** Asks the public service of the National Bank of Moldova. It keeps nothing: see Bnm for the cache. */
final readonly class BnmClient
{
    public const string ENDPOINT = 'https://www.bnm.md/en/official_exchange_rates';

    /** Set a timeout in the HTTP client: PSR-18 has no option for it. */
    public function __construct(
        private ClientInterface $http,
        private RequestFactoryInterface $requests,
        private string $endpoint = self::ENDPOINT,
    ) {}

    /**
     * @throws BnmUnavailable
     * @throws RatesNotPublished
     */
    public function fetch(DateTimeInterface $date): RateSheet
    {
        $url = $this->endpoint.'?get_xml=1&date='.$date->format('d.m.Y');

        try {
            $response = $this->http->sendRequest($this->requests->createRequest('GET', $url));
        } catch (ClientExceptionInterface $exception) {
            throw new BnmUnavailable('BNM could not be reached.', previous: $exception);
        }

        // This is how BNM says that it has no rates for the day.
        if ($response->getStatusCode() === 404) {
            throw new RatesNotPublished($date);
        }

        if ($response->getStatusCode() !== 200) {
            throw new BnmUnavailable("BNM answered with status {$response->getStatusCode()}.");
        }

        $sheet = BnmXml::parse((string) $response->getBody());

        if ($sheet->date->format('Y-m-d') !== $date->format('Y-m-d')) {
            throw new BnmUnavailable('BNM answered with rates of another day.');
        }

        return $sheet;
    }
}
