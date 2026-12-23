<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Phone;

/**
 * Prefixes that can be assigned under the National Numbering Plan in force since 1 January 2026
 * (ANRCETI Decision 44 of 17.11.2025, table 3). Everything that is not listed is not allocable.
 *
 * @internal
 */
final class NumberingPlan
{
    private const array PREFIXES = [
        PhoneType::Mobile->value => [
            '60', '61', '62', '63', '64', '65', '66', '67', '68', '69',
            '75', '76', '77', '78', '79',
        ],
        PhoneType::Landline->value => [
            '22', '32',
            '210', '215', '216', '219', '230', '231', '235', '236', '237',
            '241', '242', '243', '244', '246', '247', '248', '249', '250', '251', '252', '254', '256', '258', '259',
            '262', '263', '264', '265', '268', '269', '271', '272', '273', '291', '293', '294', '297', '298', '299',
            '330', '331', '335', '336', '337',
            '341', '342', '343', '344', '346', '347', '348', '349', '350', '351', '352', '356', '358', '359',
            '362', '363', '364', '365', '368', '369', '371', '372', '373', '391', '393', '394', '397', '398', '399',
            '533', '552', '555', '557',
        ],
        PhoneType::LocationIndependent->value => ['30', '38'],
        PhoneType::Machine->value => ['41', '42', '43', '44'],
        PhoneType::Freephone->value => ['800'],
        PhoneType::UniversalAccess->value => ['803'],
        PhoneType::SharedCost->value => ['808'],
        PhoneType::Transport->value => ['814'],
        PhoneType::DataAccess->value => ['821'],
        PhoneType::Premium->value => ['900', '905', '906'],
    ];

    /** The prefix of a national number (without the leading 0), or null when it is not in the plan. */
    public static function prefixOf(string $national): ?string
    {
        foreach (self::PREFIXES as $prefixes) {
            foreach ($prefixes as $prefix) {
                if (str_starts_with($national, $prefix)) {
                    return $prefix;
                }
            }
        }

        return null;
    }

    public static function typeOf(string $national): ?PhoneType
    {
        $prefix = self::prefixOf($national);

        foreach (self::PREFIXES as $type => $prefixes) {
            if (in_array($prefix, $prefixes, true)) {
                return PhoneType::from($type);
            }
        }

        return null;
    }

    /** Number of digits after +373. */
    public static function lengthFor(PhoneType $type): int
    {
        return $type === PhoneType::Machine ? 9 : 8;
    }
}
