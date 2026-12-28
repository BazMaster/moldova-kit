# Moldova Kit

**English** | [Română](README.ro.md) | [Русский](README.ru.md)

[![CI](https://github.com/BazMaster/moldova-kit/actions/workflows/ci.yml/badge.svg)](https://github.com/BazMaster/moldova-kit/actions/workflows/ci.yml)

Everything a PHP app needs to work in Moldova: IDs, bank accounts, phones and official exchange rates, in one small package.

Run this in your project. In an empty folder run `composer init -n` first.

```bash
composer require bazmaster/moldova-kit guzzlehttp/guzzle
```

```php
Idnp::isValid('2900123456789');               // true
Iban::parse('md69aa123456789012345678');      // MD69AA123456789012345678
Phone::parse('060 123-456')->type();          // PhoneType::Mobile, stored as +37360123456
$bnm->rate('EUR')->toMdl('100');              // lei as a string, by the official rate of today
```

Output of [examples/demo.php](examples/demo.php), run on 23 December 2026:

```text
IDNP 2900123456789       valid format
IDNO 2900123456789       it starts with the wrong digit
IBAN                     MD69 AA12 3456 7890 1234 5678, bank AA
IBAN with a typo         Invalid IBAN: its check digits do not match.
Phone 060 123-456        +37360123456, mobile
EUR on 23.12.2026        20.0789 MDL, 100 EUR = 2007.89 MDL
```

> **A valid format does not prove that a person, a company, an account or a phone number exists.**
> The package only finds values that cannot be right. All numbers on this page are invented.

The classes are in `BazMaster\MoldovaKit`: `Identity\Idnp`, `Identity\Idno`, `Banking\Iban`, `Phone\Phone`, `Phone\PhoneType`,
`Rates\Bnm`, `Reason`. The demo shows every `use` line.

Needs PHP 8.3 or newer. Laravel 12 and 13 are supported but not required.

Tried it? [Tell me what happened](https://github.com/BazMaster/moldova-kit/issues/10). One line is enough, also if you stopped at the first step.

## IDNP, IDNO, IBAN and phone numbers

`Idnp`, `Idno`, `Iban` and `Phone` have the same four methods:

```php
use BazMaster\MoldovaKit\Banking\Iban;
use BazMaster\MoldovaKit\InvalidValue;

Iban::isValid($input);   // bool
Iban::check($input);     // null, or a Reason such as Reason::WrongCheckDigits
Iban::tryParse($input);  // Iban or null

try {
    $iban = Iban::parse($input);
} catch (InvalidValue $exception) {
    $exception->reason;        // Reason::WrongCheckDigits
    $exception->getMessage();  // "Invalid IBAN: its check digits do not match."
}
```

The input must be a string.
The message never contains the rejected value, so personal data does not get into your logs.
Use `(string) $iban` or `$iban->value` to store the normalized value.

| Class | What is checked | Extra methods |
|---|---|---|
| `Identity\Idnp` | 13 digits, starts with 2 | |
| `Identity\Idno` | 13 digits, starts with 1 | |
| `Banking\Iban` | `MD`, 24 characters, check digits. Spaces and lower case are accepted | `format()`, `bankCode()`, `bankName()`, `accountNumber()` |
| `Phone\Phone` | Code and length by the National Numbering Plan of 2026 | `type()`, `isMobile()`, `isLandline()`, `formatInternational()`, `formatNational()` |

`Phone` understands `+373 60 123 456`, `0037360123456`, `37360123456`, `060123456` and `60123456`,
and always stores `+37360123456`.

`$iban->bankName()` gives the official Romanian name by the [list of BNM](docs/sources.md#names-of-banks), for example
`BC "Moldindconbank" S.A.` for the code `ML`. The list also has payment companies and the State Treasury.
An unknown code gives `null`, and the IBAN stays valid. A renamed bank has its new name; a closed bank that BNM removed gives `null`.

## Exchange rates of the National Bank of Moldova

This example uses `composer require symfony/cache` as the cache. Any other PSR-16 cache works too.

```php
use BazMaster\MoldovaKit\Rates\Bnm;
use BazMaster\MoldovaKit\Rates\BnmClient;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\Cache\Psr16Cache;

$cache = new Psr16Cache(new FilesystemAdapter);
$client = new BnmClient(new Client(['timeout' => 5]), new HttpFactory);
$bnm = new Bnm($client, $cache); // a PSR-16 cache; it can be left out, but see below

$rate = $bnm->rate('EUR', new DateTimeImmutable('2026-12-20'));

$rate->value;          // lei for $rate->nominal units, a string
$rate->nominal;        // 1 for EUR, but 10 or 100 for some currencies
$rate->perUnit();      // lei for one unit
$rate->toMdl('19.99'); // from the currency to lei; fromMdl() is the other way
$rate->date;           // the day of the rate, DateTimeImmutable
$rate->isStale;        // true: BNM gave no answer, this is the last known rate, see date
```

| Situation | Result |
|---|---|
| Weekend or holiday | The rate in force on that day, as BNM gives it |
| No answer from BNM for today or a past day, a rate up to 10 days old is in the cache | That rate with `isStale = true`. **Tell your users** |
| No answer from BNM, nothing suitable in the cache | `BnmUnavailable` |
| BNM has no rates for the day, for example a future one, and the cache has nothing suitable | `RatesNotPublished` |
| No such currency | `UnknownCurrency` |

These exceptions are in `BazMaster\MoldovaKit\Rates`. Catch them: any call can meet an outage.

During an outage the first call for a day waits for the timeout of your HTTP client. With a cache, the next calls for the
same day do not ask BNM for 60 seconds.

Without a cache every call asks BNM, and there is no last known rate for an outage.
With a date, only the calendar day matters, as it is written in its own time zone. Without a date you get today in Moldova.
Amounts are strings with a decimal point, such as `1250.50`, never floats. `1250,50` is rejected. Conversion rounds once, half up; the second argument is the number of decimals.

## Laravel

The service provider is found automatically, and rates use your default cache.

```php
use BazMaster\MoldovaKit\Laravel\Facades\Bnm;
use BazMaster\MoldovaKit\Laravel\Rules\{ValidIban, ValidIdno, ValidIdnp, ValidPhone};

$request->validate([
    'idnp'   => ['required', new ValidIdnp],
    'idno'   => ['nullable', new ValidIdno],
    'iban'   => ['required', new ValidIban],
    'mobile' => ['required', new ValidPhone(mobileOnly: true)],
]);

Bnm::rate('EUR', now()->subDay())->toMdl('19.99');
```

The messages of these rules are in English, Romanian and Russian and follow the locale of the application.
Laravel translates its own rules, such as `required`, separately.
The rules check the value but do not change it: store `(string) Phone::parse($value)`.

For a form request, copy [ContactRequest.php](examples/laravel/ContactRequest.php) to
`app/Http/Requests`. Its `rules()` validate the input and `normalizedContact()` returns the values to save.
Replace its `authorize()` with your application's authorization check. In a controller, type-hint the request:

```php
use App\Http\Requests\ContactRequest;
use App\Models\Contact;

public function store(ContactRequest $request): Contact
{
    return Contact::create($request->normalizedContact());
}
```

This example assumes your `Contact` model allows mass assignment of `phone` and `iban`. A valid format does not
prove that a number or account exists.

```bash
php artisan vendor:publish --tag=moldova-kit-config   # timeout, cache store, pause after a failure
php artisan vendor:publish --tag=moldova-kit-lang     # messages
```

### Load the rates before visitors come

```bash
php artisan moldova-kit:rates              # today in Moldova
php artisan moldova-kit:rates 2026-12-22   # another day
```

```text
Rates for 2026-12-22: 40 currencies.
```

The command puts the rates into the cache. When BNM gives no answer, has no rates for the day or only old rates are
known, it prints a message and returns the exit code 1. A wrong date gives the code 2. Run it on a schedule:

```php
// routes/console.php
use Illuminate\Support\Facades\Schedule;

Schedule::command('moldova-kit:rates')->hourly();
```

The first successful run of a day asks BNM, and the next ones find the rates in the cache. After an outage the next run
tries again, unless another request failed less than 60 seconds before it. The [scheduler of Laravel](https://laravel.com/docs/scheduling#running-the-scheduler) must be running, and
the cache store must be shared with the web application: `array` and `null` keep nothing between requests, and the command does not notice it.

## Values for tests

```php
use BazMaster\MoldovaKit\Testing\FakeData;

$fake = new FakeData(seed: 42); // the same seed gives the same values
$fake->idnp();
$fake->idno();
$fake->iban();
$fake->mobile();
$fake->landline();
```

To test exchange rates without BNM, give `BnmClient` a fake PSR-18 client, for example Guzzle with a `MockHandler`.
In Laravel bind your own `BnmClient` in the container.

> **A generated number can belong to a real person by chance.** This is most likely for phones, because Moldova
> reserves no numbers for examples: never call them or send them messages. IDNP and IDNO use the year `900` and
> IBAN uses the bank `XX`, which should not exist, but this is not a guarantee.

## Limitations

- **The check digit of IDNP and IDNO is not verified.** The government decisions mention it but do not explain how to
  calculate it, and we did not find another official text. A typo inside the number is not noticed.
- A person or company can have a tax code that is not an IDNP or IDNO, for example foreigners without an IDNP.
  Do not make the field required for everyone.
- If you know of an issued IDNP that does not start with 2, please open an issue without the number itself.
  The current decision allows only 2.
- The IBAN check does not look at whether the bank code exists. `bankName()` knows the list of BNM of 21 December 2026;
  later changes need a new version of the package. A name does not prove that the bank has a licence today.
- A saved rate is not asked again for 30 days, so a later correction by BNM would not be seen.
- Phone codes show the type of number, not the operator. Short numbers such as 112 are not accepted.
- The numbering plan is the one in force since 1 January 2026. Older codes that it dropped are rejected.
- The public service of BNM has no promise of availability. Use a cache.

Where every rule comes from: [docs/sources.md](docs/sources.md).

## Similar packages

- [ihangan/laravel-moldova-exchange-rates](https://github.com/ihangan/laravel-moldova-exchange-rates): BNM rates in the
  database of a Laravel application, with a schedule. Take it if you need a history of rates in a table.
- [ihangan/laravel-moldova-cuatm](https://github.com/ihangan/laravel-moldova-cuatm): towns and villages of Moldova.
- [osoian/bnm-rates](https://github.com/OsoianMarcel/bnm-rates): BNM rates for older PHP versions.

## Development

See [CONTRIBUTING.md](CONTRIBUTING.md). You need only Docker. License: [MIT](LICENSE).
