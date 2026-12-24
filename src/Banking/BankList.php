<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Banking;

/**
 * Identifiers that BNM assigns for the IBAN, from its list of 21 December 2026 (see docs/sources.md).
 *
 * The list also has participants that are not banks, such as the State Treasury and payment companies.
 *
 * @internal
 */
final class BankList
{
    /** Names as in the Romanian list. Only quotes and the letters ș and ț are written in one way. */
    private const array NAMES = [
        'AG' => 'BC "MAIB" S.A.',
        'PR' => 'B.C. "ProCredit Bank" S.A.',
        'CM' => 'B.C. "COMERȚBANK" S.A.',
        'EN' => 'B.C. "ENERGBANK" S.A.',
        'EC' => 'BC "EuroCreditBank" S.A.',
        'EX' => '"INTESA SANPAOLO BANK" S.A.',
        'FT' => '"FinComBank" S.A.',
        'MO' => 'OTP Bank S.A.',
        'ML' => 'BC "Moldindconbank" S.A.',
        'VI' => 'B.C. "VICTORIABANK" S.A.',
        'NB' => 'Banca Națională a Moldovei',
        'TR' => 'Trezoreria de Stat din cadrul Ministerului Finanțelor',
        'TI' => 'Centrul de casă și decontări din or.Tiraspol',
        'DC' => 'Depozitarul central unic al valorilor mobiliare',
        'FG' => 'Fondul de garantare a depozitelor în sistemul bancar',
        'PN' => '"Paynet Services" SRL',
        'AR' => '"BPAY" SRL',
        'QW' => '"QIWI-M" SRL',
        'PM' => '"Paymaster" SRL',
        'MC' => '"Moldcell" SA',
    ];

    public static function name(string $code): ?string
    {
        return self::NAMES[$code] ?? null;
    }
}
