<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Rates;

use InvalidArgumentException;
use SimpleXMLElement;

/**
 * Reads the XML of BNM. One entry that looks wrong rejects the whole answer:
 * a missing rate is easier to notice than a wrong one.
 *
 * @internal
 */
final class BnmXml
{
    /** @throws BnmUnavailable */
    public static function parse(string $xml): RateSheet
    {
        $root = self::load($xml);

        if ($root === null || $root->getName() !== 'ValCurs' || count($root->Valute) === 0) {
            throw new BnmUnavailable('The answer of BNM is not the expected XML.');
        }

        $date = Day::fromBnm((string) $root['Date'])
            ?? throw new BnmUnavailable('The answer of BNM has no valid date.');

        $rates = [];

        foreach ($root->Valute as $entry) {
            $currency = (string) $entry->CharCode;
            $nominal = filter_var((string) $entry->Nominal, FILTER_VALIDATE_INT);

            if ($nominal === false || isset($rates[$currency])) {
                throw new BnmUnavailable('The answer of BNM has a rate that cannot be read.');
            }

            try {
                $rates[$currency] = new Rate($currency, $nominal, (string) $entry->Value, $date);
            } catch (InvalidArgumentException $exception) {
                throw new BnmUnavailable('The answer of BNM has a rate that cannot be read.', previous: $exception);
            }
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
}
