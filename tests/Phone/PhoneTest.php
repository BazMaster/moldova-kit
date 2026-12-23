<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Tests\Phone;

use BazMaster\MoldovaKit\Phone\Phone;
use BazMaster\MoldovaKit\Phone\PhoneType;
use BazMaster\MoldovaKit\Reason;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The numbers follow simple patterns. Never call them: they can belong to someone by chance. */
final class PhoneTest extends TestCase
{
    #[DataProvider('waysToWriteOneNumber')]
    public function test_every_usual_form_gives_the_same_number(string $input): void
    {
        self::assertSame('+37360000000', (string) Phone::parse($input));
    }

    /** @return iterable<array{string}> */
    public static function waysToWriteOneNumber(): iterable
    {
        yield ['+37360000000'];
        yield ['+373 60 000 000'];
        yield ['+373 (60) 000-000'];
        yield ['0037360000000'];
        yield ['37360000000'];
        yield ['060000000'];
        yield ['060 000 000'];
        yield ['60000000'];
        yield ["+373\u{00A0}60.000.000"];
    }

    #[DataProvider('numbersByType')]
    public function test_it_finds_the_type_of_a_number(string $input, PhoneType $type): void
    {
        self::assertSame($type, Phone::parse($input)->type());
    }

    /** @return iterable<string, array{string, PhoneType}> */
    public static function numbersByType(): iterable
    {
        yield 'mobile 69' => ['069000000', PhoneType::Mobile];
        yield 'mobile 75' => ['075000000', PhoneType::Mobile];
        yield 'Chișinău' => ['022000000', PhoneType::Landline];
        yield 'Chișinău, new code' => ['032000000', PhoneType::Landline];
        yield 'code 231' => ['023100000', PhoneType::Landline];
        yield 'Bender' => ['055200000', PhoneType::Landline];
        yield 'location independent' => ['030000000', PhoneType::LocationIndependent];
        yield 'machine, 9 digits' => ['+373410000000', PhoneType::Machine];
        yield 'freephone' => ['080000000', PhoneType::Freephone];
        yield 'universal access' => ['080300000', PhoneType::UniversalAccess];
        yield 'shared cost' => ['080800000', PhoneType::SharedCost];
        yield 'transport' => ['081400000', PhoneType::Transport];
        yield 'data access' => ['082100000', PhoneType::DataAccess];
        yield 'premium' => ['090000000', PhoneType::Premium];
    }

    public function test_it_tells_mobile_and_landline_numbers_apart(): void
    {
        self::assertTrue(Phone::parse('060000000')->isMobile());
        self::assertFalse(Phone::parse('060000000')->isLandline());
        self::assertTrue(Phone::parse('022000000')->isLandline());
        self::assertFalse(Phone::parse('022000000')->isMobile());
    }

    public function test_it_formats_numbers_with_short_and_long_codes(): void
    {
        self::assertSame('+373 60 123 456', Phone::parse('060123456')->formatInternational());
        self::assertSame('060 123 456', Phone::parse('+37360123456')->formatNational());
        self::assertSame('+373 231 12 345', Phone::parse('023112345')->formatInternational());
    }

    public function test_the_town_code_373_is_not_taken_for_the_country_code(): void
    {
        self::assertSame('+37337300000', (string) Phone::parse('37300000'));
        self::assertSame('+37337300000', (string) Phone::parse('+37337300000'));
    }

    #[DataProvider('invalidNumbers')]
    public function test_it_explains_why_a_number_is_rejected(string $input, Reason $reason): void
    {
        self::assertSame($reason, Phone::check($input));
    }

    /** @return iterable<string, array{string, Reason}> */
    public static function invalidNumbers(): iterable
    {
        yield 'empty' => ['', Reason::Blank];
        yield 'only separators' => [' - ', Reason::Blank];
        yield 'only a plus' => ['+', Reason::InvalidCharacters];
        yield 'letters' => ['06000000a', Reason::InvalidCharacters];
        yield 'two pluses' => ['++37360000000', Reason::InvalidCharacters];
        yield 'broken UTF-8' => ["06000000\xFF", Reason::InvalidCharacters];
        yield 'Romania' => ['+40700000000', Reason::WrongCountry];
        yield 'too short' => ['06000000', Reason::WrongLength];
        yield 'too long' => ['06000000000', Reason::WrongLength];
        yield 'mobile with 9 digits' => ['0600000000', Reason::WrongLength];
        yield 'emergency number' => ['112', Reason::WrongLength];
        yield 'machine number with 8 digits' => ['041000000', Reason::WrongLength];
        yield 'code 70 is not allocable' => ['070000000', Reason::UnallocatedPrefix];
        yield 'code 71 is not allocable' => ['071000000', Reason::UnallocatedPrefix];
        yield 'zero after the country code' => ['+373060000000', Reason::UnallocatedPrefix];
    }
}
