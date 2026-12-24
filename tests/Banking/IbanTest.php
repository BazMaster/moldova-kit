<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Tests\Banking;

use BazMaster\MoldovaKit\Banking\CheckDigits;
use BazMaster\MoldovaKit\Banking\Iban;
use BazMaster\MoldovaKit\Reason;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IbanTest extends TestCase
{
    /** The example from the IBAN regulation of BNM. */
    private const string EXAMPLE = 'MD69AA123456789012345678';

    public function test_it_reads_the_example_of_bnm(): void
    {
        $iban = Iban::parse(self::EXAMPLE);

        self::assertSame('AA', $iban->bankCode());
        self::assertSame('123456789012345678', $iban->accountNumber());
        self::assertSame('MD69 AA12 3456 7890 1234 5678', $iban->format());
    }

    public function test_it_accepts_groups_and_lower_case(): void
    {
        self::assertSame(self::EXAMPLE, (string) Iban::parse('md69 aa12 3456 7890 1234 5678'));
        self::assertSame(self::EXAMPLE, (string) Iban::parse("MD69\u{00A0}AA12 3456 7890\t1234 5678\r\n"));
    }

    public function test_the_account_part_may_have_letters(): void
    {
        // Check digits calculated separately with MOD 97-10, not by this package.
        self::assertTrue(Iban::isValid('MD73XXABCDEFGHIJKLMNOPQR'));
    }

    #[DataProvider('bankNames')]
    public function test_it_gives_the_name_of_the_bank(string $code, ?string $name): void
    {
        self::assertSame($name, self::ibanOf($code)->bankName());
    }

    /** @return iterable<string, array{string, ?string}> */
    public static function bankNames(): iterable
    {
        // The whole list of BNM (docs/sources.md): banks, then other participants.
        yield 'AG' => ['AG', 'BC "MAIB" S.A.'];
        yield 'PR' => ['PR', 'B.C. "ProCredit Bank" S.A.'];
        yield 'CM' => ['CM', 'B.C. "COMERȚBANK" S.A.'];
        yield 'EN' => ['EN', 'B.C. "ENERGBANK" S.A.'];
        yield 'EC' => ['EC', 'BC "EuroCreditBank" S.A.'];
        yield 'EX' => ['EX', '"INTESA SANPAOLO BANK" S.A.'];
        yield 'FT' => ['FT', '"FinComBank" S.A.'];
        yield 'MO' => ['MO', 'OTP Bank S.A.'];
        yield 'ML' => ['ML', 'BC "Moldindconbank" S.A.'];
        yield 'VI' => ['VI', 'B.C. "VICTORIABANK" S.A.'];
        yield 'NB' => ['NB', 'Banca Națională a Moldovei'];
        yield 'TR' => ['TR', 'Trezoreria de Stat din cadrul Ministerului Finanțelor'];
        yield 'TI' => ['TI', 'Centrul de casă și decontări din or.Tiraspol'];
        yield 'DC' => ['DC', 'Depozitarul central unic al valorilor mobiliare'];
        yield 'FG' => ['FG', 'Fondul de garantare a depozitelor în sistemul bancar'];
        yield 'PN' => ['PN', '"Paynet Services" SRL'];
        yield 'AR' => ['AR', '"BPAY" SRL'];
        yield 'QW' => ['QW', '"QIWI-M" SRL'];
        yield 'PM' => ['PM', '"Paymaster" SRL'];
        yield 'MC' => ['MC', '"Moldcell" SA'];
        yield 'unknown code' => ['XX', null];
        yield 'unknown code of digits' => ['22', null];
    }

    public function test_the_name_does_not_depend_on_the_case_of_the_input(): void
    {
        self::assertSame('BC "MAIB" S.A.', Iban::parse(strtolower((string) self::ibanOf('AG')))->bankName());
    }

    #[DataProvider('invalidIbans')]
    public function test_it_explains_why_an_iban_is_rejected(string $input, Reason $reason): void
    {
        self::assertSame($reason, Iban::check($input));
    }

    /** @return iterable<string, array{string, Reason}> */
    public static function invalidIbans(): iterable
    {
        yield 'empty' => ['', Reason::Blank];
        yield 'only spaces' => ['   ', Reason::Blank];
        yield 'dashes' => ['MD69-AA12-3456-7890-1234-5678', Reason::InvalidCharacters];
        yield 'Cyrillic A' => ['MD69АA123456789012345678', Reason::InvalidCharacters];
        yield 'another country' => ['RO69AA123456789012345678', Reason::WrongCountry];
        yield 'too short' => ['MD69AA12345678901234567', Reason::WrongLength];
        yield 'too long' => ['MD69AA1234567890123456789', Reason::WrongLength];
        yield 'one wrong digit' => ['MD69AA123456789012345679', Reason::WrongCheckDigits];
        yield 'two digits swapped' => ['MD69AA213456789012345678', Reason::WrongCheckDigits];
        yield 'letters instead of check digits' => ['MDAAAA123456789012345678', Reason::WrongCheckDigits];
    }

    public function test_check_digits_outside_02_to_98_are_rejected(): void
    {
        // 01 and 98 give the same remainder, but the standard never produces 01.
        $bban = self::bbanWithCheckDigits('98');

        self::assertTrue(Iban::isValid('MD98'.$bban));
        self::assertSame(Reason::WrongCheckDigits, Iban::check('MD01'.$bban));
    }

    /** An invented account: all zeros. */
    private static function ibanOf(string $bankCode): Iban
    {
        $bban = $bankCode.str_repeat('0', 18);

        return Iban::parse('MD'.CheckDigits::calculate('MD', $bban).$bban);
    }

    private static function bbanWithCheckDigits(string $digits): string
    {
        for ($account = 0; $account < 1000; $account++) {
            $bban = 'XX'.str_pad((string) $account, 18, '0', STR_PAD_LEFT);

            if (Iban::isValid('MD'.$digits.$bban)) {
                return $bban;
            }
        }

        self::fail("No account with the check digits {$digits} was found.");
    }
}
