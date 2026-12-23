<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Tests\Laravel;

use BazMaster\MoldovaKit\Laravel\Facades\Bnm;
use BazMaster\MoldovaKit\Laravel\MoldovaKitServiceProvider;
use BazMaster\MoldovaKit\Laravel\Rules\ValidIban;
use BazMaster\MoldovaKit\Laravel\Rules\ValidIdno;
use BazMaster\MoldovaKit\Laravel\Rules\ValidIdnp;
use BazMaster\MoldovaKit\Laravel\Rules\ValidPhone;
use BazMaster\MoldovaKit\Laravel\Rules\ValueRule;
use BazMaster\MoldovaKit\Rates\BnmClient;
use BazMaster\MoldovaKit\Tests\Rates\FakeBnm;
use DateTimeImmutable;
use GuzzleHttp\Psr7\HttpFactory;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Validator;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class LaravelTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [MoldovaKitServiceProvider::class];
    }

    public function test_the_rules_accept_valid_values(): void
    {
        $validator = Validator::make([
            'idnp' => '2900123456789',
            'idno' => 1900123456789,
            'iban' => 'MD69 AA12 3456 7890 1234 5678',
            'phone' => '022 000 000',
            'mobile' => '060 000 000',
        ], [
            'idnp' => new ValidIdnp,
            'idno' => new ValidIdno,
            'iban' => new ValidIban,
            'phone' => new ValidPhone,
            'mobile' => new ValidPhone(mobileOnly: true),
        ]);

        self::assertTrue($validator->passes());
    }

    #[DataProvider('messages')]
    public function test_messages_are_translated(string $locale, string $message): void
    {
        App::setLocale($locale);

        self::assertSame($message, self::error(new ValidPhone(mobileOnly: true), '022000000'));
    }

    /** @return iterable<array{string, string}> */
    public static function messages(): iterable
    {
        yield ['en', 'The field must be a mobile number.'];
        yield ['ro', 'Câmpul field trebuie să fie un număr de telefon mobil.'];
        yield ['ru', 'В поле field нужен номер мобильного телефона.'];
    }

    #[DataProvider('locales')]
    public function test_every_reason_has_a_message(string $locale): void
    {
        App::setLocale($locale);

        $rejected = [
            [new ValidIdnp, ['x', '1', '1900123456789']],
            [new ValidIdno, ['x', '1', '2900123456789']],
            [new ValidIban, ['-', 'RO', 'MD', 'MD00AA123456789012345678']],
            [new ValidPhone, ['x', '-', '+40700000000', '1', '070000000']],
        ];

        foreach ($rejected as [$rule, $values]) {
            foreach ($values as $value) {
                $error = self::error($rule, $value);

                // A missing translation would show its key.
                self::assertNotSame('', $error);
                self::assertStringNotContainsString('moldova-kit::', $error);
            }
        }
    }

    /** @return iterable<array{string}> */
    public static function locales(): iterable
    {
        yield ['en'];
        yield ['ro'];
        yield ['ru'];
    }

    public function test_values_that_are_not_text_are_rejected(): void
    {
        self::assertNotSame('', self::error(new ValidIdnp, ['2900123456789']));
        self::assertNotSame('', self::error(new ValidIdnp, true));
    }

    public function test_the_facade_uses_the_laravel_cache(): void
    {
        $service = new FakeBnm(['22.12.2026' => FakeBnm::euro('22.12.2026', '20.2200')]);
        App::instance(BnmClient::class, new BnmClient($service, new HttpFactory));
        $day = new DateTimeImmutable('2026-12-22');

        foreach (['first call', 'second call'] as $call) {
            self::assertSame('20.2200', Bnm::rate('EUR', $day)->value, $call);
        }

        self::assertCount(1, $service->asked);
    }

    public function test_the_client_is_built_from_the_configuration(): void
    {
        // Port 9 on this machine has no server, so the answer is a failure and not a network call.
        config(['moldova-kit.bnm.endpoint' => 'http://127.0.0.1:9/rates']);

        $this->expectExceptionMessage('BNM could not be reached.');
        Bnm::rate('EUR');
    }

    public function test_the_cache_settings_are_used(): void
    {
        config([
            'cache.stores.rates' => ['driver' => 'array'],
            'moldova-kit.bnm.cache_store' => 'rates',
            'moldova-kit.bnm.refresh_after' => 0,
        ]);
        $service = new FakeBnm([Date::yesterday('Europe/Chisinau')->format('d.m.Y') => FakeBnm::euro(
            Date::yesterday('Europe/Chisinau')->format('d.m.Y'), '20.1800',
        )]);
        App::instance(BnmClient::class, new BnmClient($service, new HttpFactory));

        Bnm::rate('EUR');
        $asked = count($service->asked);
        Bnm::rate('EUR');

        self::assertGreaterThan($asked, count($service->asked), 'With refresh_after = 0 BNM is asked again.');
        $key = 'moldova_kit.bnm.v1.'.Date::today('Europe/Chisinau')->format('Ymd');
        self::assertTrue(Cache::store('rates')->has($key));
        self::assertFalse(Cache::store()->has($key));
    }

    private static function error(ValueRule $rule, mixed $value): string
    {
        return Validator::make(['field' => $value], ['field' => [$rule]])->errors()->first('field');
    }
}
