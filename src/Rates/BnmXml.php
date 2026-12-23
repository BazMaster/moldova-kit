<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Rates;

use DateTimeImmutable;
use SimpleXMLElement;

/**
 * Reads the XML of BNM. One entry that looks wrong rejects the whole answer:
 * a missing rate is easier to notice than a wrong one.
 *
 * @internal
 */
final class BnmXml
{
    /**
     * @return RateSheet|null null when the answer is correct but has no rates
     *
     * @throws BnmUnavailable
     */
    public static function parse(string $xml): ?RateSheet
    {
        $root = self::load($xml);

        if ($root === null || $root->getName() !== 'ValCurs') {
            throw new BnmUnavailable('The answer of BNM is not the expected XML.');
        }

        if (count($root->Valute) === 0) {
            return null;
        }

        $date = Day::fromBnm((string) $root['Date'])
            ?? throw new BnmUnavailable('The answer of BNM has no valid date.');

        $rates = [];

        foreach ($root->Valute as $entry) {
            $rate = self::rate($entry, $date);

            if (isset($rates[$rate->currency])) {
                throw new BnmUnavailable("The answer of BNM has two rates for {$rate->currency}.");
            }

            $rates[$rate->currency] = $rate;
        }

        return new RateSheet($date, $rates);
    }

    private static function load(string $xml): ?SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);

        try {
            $root = simplexml_load_string($xml, options: LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return $root === false ? null : $root;
    }

    private static function rate(SimpleXMLElement $entry, DateTimeImmutable $date): Rate
    {
        $currency = trim((string) $entry->CharCode);
        $nominal = trim((string) $entry->Nominal);
        $value = trim((string) $entry->Value);

        $isValid = preg_match('/^[A-Z]{3}$/D', $currency) === 1
            && preg_match('/^[1-9]\d{0,8}$/D', $nominal) === 1
            && preg_match('/^\d{1,9}(\.\d{1,10})?$/D', $value) === 1
            && trim($value, '0.') !== '';

        if (! $isValid || ! is_numeric($value)) {
            throw new BnmUnavailable('The answer of BNM has a rate that cannot be read.');
        }

        return new Rate($currency, (int) $nominal, $value, $date);
    }
}
