<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Tests\Laravel;

use App\Http\Requests\ContactRequest;
use BazMaster\MoldovaKit\Laravel\MoldovaKitServiceProvider;
use BazMaster\MoldovaKit\Phone\Phone;
use BazMaster\MoldovaKit\Testing\FakeData;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase;

require_once __DIR__.'/../../examples/laravel/ContactRequest.php';

final class FormRequestExampleTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [MoldovaKitServiceProvider::class];
    }

    protected function defineRoutes($router): void
    {
        Route::post('/contact', fn (ContactRequest $request): array => $request->normalizedContact());
    }

    public function test_it_returns_only_normalized_validated_values(): void
    {
        $fake = new FakeData(42);
        $phone = $fake->mobile();
        $iban = $fake->iban();

        $this->postJson('/contact', [
            'phone' => Phone::parse($phone)->formatNational(),
            'iban' => strtolower(implode(' ', str_split($iban, 4))),
            'extra' => 'ignored',
        ])->assertOk()->assertExactJson(['phone' => $phone, 'iban' => $iban]);
    }

    public function test_invalid_or_non_string_values_do_not_reach_normalization(): void
    {
        $this->postJson('/contact', ['phone' => ['invalid'], 'iban' => 'invalid'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone', 'iban']);

        $this->postJson('/contact', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone', 'iban']);
    }
}
