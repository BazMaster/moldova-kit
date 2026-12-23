<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Tests\Testing;

use BazMaster\MoldovaKit\Banking\Iban;
use BazMaster\MoldovaKit\Identity\Idno;
use BazMaster\MoldovaKit\Identity\Idnp;
use BazMaster\MoldovaKit\Phone\Phone;
use BazMaster\MoldovaKit\Testing\FakeData;
use PHPUnit\Framework\TestCase;

final class FakeDataTest extends TestCase
{
    public function test_generated_values_pass_the_checks(): void
    {
        $fake = new FakeData(1);

        for ($i = 0; $i < 200; $i++) {
            self::assertNull(Idnp::check($fake->idnp()));
            self::assertNull(Idno::check($fake->idno()));
            self::assertNull(Iban::check($fake->iban()));
            self::assertTrue(Phone::parse($fake->mobile())->isMobile());
            self::assertTrue(Phone::parse($fake->landline())->isLandline());
        }
    }

    public function test_the_same_seed_gives_the_same_values(): void
    {
        self::assertSame((new FakeData(7))->iban(), (new FakeData(7))->iban());
        self::assertNotSame((new FakeData(7))->iban(), (new FakeData(8))->iban());
    }

    public function test_values_cannot_be_taken_for_issued_ones(): void
    {
        $fake = new FakeData;

        self::assertStringStartsWith('2900', $fake->idnp());
        self::assertStringStartsWith('1900', $fake->idno());
        self::assertSame('XX', Iban::parse($fake->iban())->bankCode());
    }
}
