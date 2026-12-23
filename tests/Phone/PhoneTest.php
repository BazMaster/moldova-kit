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
        yield ["+373\u{202F}60\u{2011}000\u{2013}000"];
        yield ['+373 (0) 60 000 000'];
        yield ['00373060000000'];
        yield ["\u{200E}060000000"];
        yield ["\u{202A}+373 60 000 000\u{202C}"];
        yield ["\u{2068}060000000\u{2069}"];
        yield ['060/000000'];
        yield ["060\t000000\r\n"];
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

    /** The table is written out again from the official plan, so a slip in NumberingPlan is noticed. */
    public function test_only_the_codes_of_the_official_plan_are_accepted(): void
    {
        $plan = [
            'mobile' => '60-69 75-79',
            'landline' => '22 32 210 215-216 219 230-231 235-237 241-244 246-252 254 256 258-259 262-265 268-269 '
                .'271-273 291 293-294 297-299 330-331 335-337 341-344 346-352 356 358-359 362-365 368-369 371-373 '
                .'391 393-394 397-399 533 552 555 557',
            'location_independent' => '30 38',
            'machine' => '41-44',
            'freephone' => '800',
            'universal_access' => '803',
            'shared_cost' => '808',
            'transport' => '814',
            'data_access' => '821',
            'premium' => '900 905-906',
        ];
        $expected = [];

        foreach ($plan as $type => $ranges) {
            foreach (explode(' ', $ranges) as $range) {
                [$first, $last] = [...explode('-', $range), $range];

                foreach (range((int) $first, (int) $last) as $code) {
                    // A code of two digits covers ten codes of three digits.
                    foreach ($code < 100 ? range($code * 10, $code * 10 + 9) : [$code] as $threeDigits) {
                        $expected[$threeDigits] = $type;
                    }
                }
            }
        }

        for ($code = 200; $code < 1000; $code++) {
            $length = ($expected[$code] ?? '') === 'machine' ? 9 : 8;
            $phone = Phone::tryParse('+373'.str_pad((string) $code, $length, '0'));

            self::assertSame($expected[$code] ?? null, $phone?->type()->value, "Code {$code}");
        }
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
        yield 'two zeros after the country code' => ['+3730060000000', Reason::UnallocatedPrefix];
    }
}
