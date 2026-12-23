<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Tests\Identity;

use BazMaster\MoldovaKit\Identity\Idno;
use BazMaster\MoldovaKit\Identity\Idnp;
use BazMaster\MoldovaKit\InvalidValue;
use BazMaster\MoldovaKit\Reason;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** All numbers here are invented: the year part 900 was never used. */
final class IdentityNumberTest extends TestCase
{
    public function test_it_accepts_the_official_format(): void
    {
        self::assertTrue(Idnp::isValid('2900123456789'));
        self::assertTrue(Idno::isValid('1900123456789'));
        self::assertSame('2900123456789', (string) Idnp::parse('2900123456789'));
    }

    #[DataProvider('invalidNumbers')]
    public function test_it_explains_why_a_number_is_rejected(string $input, Reason $reason): void
    {
        self::assertSame($reason, Idnp::check($input));
        self::assertFalse(Idnp::isValid($input));
        self::assertNull(Idnp::tryParse($input));
    }

    /** @return iterable<string, array{string, Reason}> */
    public static function invalidNumbers(): iterable
    {
        yield 'empty' => ['', Reason::Blank];
        yield 'letters' => ['29001234567AB', Reason::InvalidCharacters];
        yield 'spaces' => ['2900 123456789', Reason::InvalidCharacters];
        yield 'line break at the end' => ["2900123456789\n", Reason::InvalidCharacters];
        yield 'Arabic digits' => ['٢٩٠٠١٢٣٤٥٦٧٨٩', Reason::InvalidCharacters];
        yield '12 digits' => ['290012345678', Reason::WrongLength];
        yield '14 digits' => ['29001234567890', Reason::WrongLength];
        yield 'an IDNO' => ['1900123456789', Reason::WrongPrefix];
    }

    public function test_an_idno_must_not_be_an_idnp(): void
    {
        self::assertSame(Reason::WrongPrefix, Idno::check('2900123456789'));
    }

    public function test_the_exception_has_the_reason_but_not_the_value(): void
    {
        try {
            Idnp::parse('1900123456789');
            self::fail('An exception was expected.');
        } catch (InvalidValue $exception) {
            self::assertSame(Reason::WrongPrefix, $exception->reason);
            self::assertStringContainsString('IDNP', $exception->getMessage());
            self::assertStringNotContainsString('1900123456789', (string) $exception, 'The stack trace is clean too.');
        }
    }
}
