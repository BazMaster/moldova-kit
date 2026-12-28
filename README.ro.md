# Moldova Kit

[English](README.md) | **Română** | [Русский](README.ru.md)

[![CI](https://github.com/BazMaster/moldova-kit/actions/workflows/ci.yml/badge.svg)](https://github.com/BazMaster/moldova-kit/actions/workflows/ci.yml)

Tot ce îi trebuie unei aplicații PHP ca să lucreze în Moldova: IDNP și IDNO, conturi bancare, telefoane și cursuri valutare oficiale, într-un singur pachet mic.

Rulați în proiectul dumneavoastră. Într-un dosar gol rulați mai întâi `composer init -n`.

```bash
composer require bazmaster/moldova-kit guzzlehttp/guzzle
```

```php
Idnp::isValid('2900123456789');               // true
Iban::parse('md69aa123456789012345678');      // MD69AA123456789012345678
Phone::parse('060 123-456')->type();          // PhoneType::Mobile, se păstrează ca +37360123456
$bnm->rate('EUR')->toMdl('100');              // suma în lei ca text, la cursul oficial de azi
```

Rezultatul [examples/demo.php](examples/demo.php), rulat la 23 decembrie 2026:

```text
IDNP 2900123456789       valid format
IDNO 2900123456789       it starts with the wrong digit
IBAN                     MD69 AA12 3456 7890 1234 5678, bank AA
IBAN with a typo         Invalid IBAN: its check digits do not match.
Phone 060 123-456        +37360123456, mobile
EUR on 23.12.2026        20.0789 MDL, 100 EUR = 2007.89 MDL
```

> **Un format corect nu dovedește că persoana, compania, contul sau numărul de telefon există.**
> Pachetul găsește doar valorile care sigur sunt greșite. Toate numerele de pe această pagină sunt inventate.

Clasele sunt în `BazMaster\MoldovaKit`: `Identity\Idnp`, `Identity\Idno`, `Banking\Iban`, `Phone\Phone`, `Phone\PhoneType`,
`Rates\Bnm`, `Reason`. Toate liniile `use` sunt în exemplul demo.

Este nevoie de PHP 8.3 sau mai nou. Laravel 12 și 13 sunt acceptate, dar nu obligatorii.

L-ați încercat? [Scrieți ce a ieșit](https://github.com/BazMaster/moldova-kit/issues/10). Ajunge un rând, chiar dacă v-ați oprit la primul pas.

## IDNP, IDNO, IBAN și telefoane

`Idnp`, `Idno`, `Iban` și `Phone` au aceleași patru metode:

```php
use BazMaster\MoldovaKit\Banking\Iban;
use BazMaster\MoldovaKit\InvalidValue;

Iban::isValid($input);   // bool
Iban::check($input);     // null sau motivul, de exemplu Reason::WrongCheckDigits
Iban::tryParse($input);  // Iban sau null

try {
    $iban = Iban::parse($input);
} catch (InvalidValue $exception) {
    $exception->reason;        // Reason::WrongCheckDigits
    $exception->getMessage();  // "Invalid IBAN: its check digits do not match."
}
```

Valoarea trebuie să fie text (string).
Mesajul nu conține niciodată valoarea respinsă, astfel încât datele personale nu ajung în jurnale.
Pentru stocare folosiți `(string) $iban` sau `$iban->value`: este valoarea în forma unică.

| Clasa | Ce se verifică | Metode suplimentare |
|---|---|---|
| `Identity\Idnp` | 13 cifre, prima este 2 | |
| `Identity\Idno` | 13 cifre, prima este 1 | |
| `Banking\Iban` | `MD`, 24 de caractere, cifrele de control. Se acceptă spații și litere mici | `format()`, `bankCode()`, `bankName()`, `accountNumber()` |
| `Phone\Phone` | Codul și lungimea conform Planului Național de Numerotație din 2026 | `type()`, `isMobile()`, `isLandline()`, `formatInternational()`, `formatNational()` |

`Phone` înțelege `+373 60 123 456`, `0037360123456`, `37360123456`, `060123456` și `60123456`
și păstrează întotdeauna `+37360123456`.

`$iban->bankName()` dă denumirea oficială în limba română din [lista BNM](docs/sources.md#names-of-banks), de exemplu
`BC "Moldindconbank" S.A.` pentru codul `ML`. În listă sunt și companii de plăți și Trezoreria de Stat.
Un cod necunoscut dă `null`, iar IBAN-ul rămâne valid. O bancă redenumită are denumirea nouă; o bancă închisă, pe care BNM a scos-o din listă, dă `null`.

## Cursurile Băncii Naționale a Moldovei

Cache-ul din acest exemplu: `composer require symfony/cache`. Merge și orice alt cache PSR-16.

```php
use BazMaster\MoldovaKit\Rates\Bnm;
use BazMaster\MoldovaKit\Rates\BnmClient;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\Cache\Psr16Cache;

$cache = new Psr16Cache(new FilesystemAdapter);
$client = new BnmClient(new Client(['timeout' => 5]), new HttpFactory);
$bnm = new Bnm($client, $cache); // un cache PSR-16; poate lipsi, dar vedeți mai jos

$rate = $bnm->rate('EUR', new DateTimeImmutable('2026-12-20'));

$rate->value;          // lei pentru $rate->nominal unități, ca text
$rate->nominal;        // 1 pentru EUR, dar 10 sau 100 pentru unele valute
$rate->perUnit();      // lei pentru o unitate
$rate->toMdl('19.99'); // din valută în lei; fromMdl() face invers
$rate->date;           // ziua cursului, DateTimeImmutable
$rate->isStale;        // true: BNM nu a răspuns, acesta este ultimul curs cunoscut, vedeți date
```

| Situația | Rezultatul |
|---|---|
| Weekend sau sărbătoare | Cursul în vigoare în acea zi, așa cum îl dă BNM |
| BNM nu a răspuns pentru azi sau pentru o zi trecută, în cache este un curs de cel mult 10 zile | Acel curs și `isStale = true`. **Anunțați utilizatorii** |
| BNM nu a răspuns, în cache nu este un curs potrivit | `BnmUnavailable` |
| BNM nu are cursuri pentru acea zi, de exemplu una viitoare, iar în cache nu este nimic potrivit | `RatesNotPublished` |
| Nu există o astfel de valută | `UnknownCurrency` |

Aceste excepții sunt în `BazMaster\MoldovaKit\Rates`. Tratați-le: o întrerupere este posibilă la orice apel.

La o întrerupere, primul apel pentru o zi așteaptă cât permite clientul HTTP. Cu un cache, următoarele apeluri pentru
aceeași zi nu întreabă BNM timp de 60 de secunde.

Fără cache, fiecare apel întreabă BNM, iar la o întrerupere nu există ultimul curs cunoscut.
Dacă indicați data, contează doar ziua calendaristică, așa cum este scrisă în fusul ei orar. Fără dată primiți ziua de azi din Moldova.
Sumele sunt texte cu punct zecimal, de exemplu `1250.50`, niciodată float. Forma `1250,50` este respinsă. Rotunjirea se face o singură dată, jumătatea în sus; al doilea argument este numărul de zecimale.

## Laravel

Service provider-ul este găsit automat, iar cursurile folosesc cache-ul implicit al aplicației.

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

Mesajele acestor reguli sunt în engleză, română și rusă și urmează limba aplicației.
Regulile proprii, de exemplu `required`, sunt traduse separat de Laravel.
Regulile verifică valoarea, dar nu o schimbă: salvați `(string) Phone::parse($value)`.

Pentru o cerere de formular, copiați [ContactRequest.php](examples/laravel/ContactRequest.php) în
`app/Http/Requests`. Metoda `rules()` verifică datele, iar `normalizedContact()` întoarce valorile de salvat.
Înlocuiți `authorize()` cu verificarea de autorizare a aplicației. Într-un controler, declarați tipul cererii:

```php
use App\Http\Requests\ContactRequest;
use App\Models\Contact;

public function store(ContactRequest $request): Contact
{
    return Contact::create($request->normalizedContact());
}
```

Exemplul presupune că modelul `Contact` permite atribuirea în masă pentru `phone` și `iban`. Un format valid
nu dovedește că numărul sau contul există.

```bash
php artisan vendor:publish --tag=moldova-kit-config   # timp de așteptare, cache, pauza după o eroare
php artisan vendor:publish --tag=moldova-kit-lang     # mesaje
```

### Încărcarea cursurilor înainte de venirea vizitatorilor

```bash
php artisan moldova-kit:rates              # ziua de azi în Moldova
php artisan moldova-kit:rates 2026-12-22   # altă zi
```

```text
Rates for 2026-12-22: 40 currencies.
```

Comanda pune cursurile în cache. Dacă BNM nu răspunde, nu are cursuri pentru acea zi sau sunt cunoscute doar cursuri
vechi, comanda afișează un mesaj și returnează codul de ieșire 1. O dată greșită dă codul 2. Programați rularea periodică a comenzii:

```php
// routes/console.php
use Illuminate\Support\Facades\Schedule;

Schedule::command('moldova-kit:rates')->hourly();
```

Prima rulare reușită a zilei întreabă BNM, iar următoarele găsesc cursurile în cache. După o întrerupere, următoarea
rulare încearcă din nou, dacă nicio altă cerere nu a eșuat cu mai puțin de 60 de secunde înainte. [Scheduler-ul Laravel](https://laravel.com/docs/scheduling#running-the-scheduler) trebuie să fie
pornit, iar cache-ul trebuie să fie comun cu aplicația web: `array` și `null` nu păstrează nimic între cereri, iar comanda nu observă acest lucru.

## Valori pentru teste

```php
use BazMaster\MoldovaKit\Testing\FakeData;

$fake = new FakeData(seed: 42); // același număr dă aceleași valori
$fake->idnp();
$fake->idno();
$fake->iban();
$fake->mobile();
$fake->landline();
```

Pentru a testa cursurile fără BNM, dați clasei `BnmClient` un client PSR-18 fals, de exemplu Guzzle cu `MockHandler`.
În Laravel înregistrați în container propriul `BnmClient`.

> **Un număr generat poate aparține din întâmplare unei persoane reale.** Riscul este cel mai mare la telefoane, pentru că
> în Moldova nu există numere rezervate pentru exemple: nu sunați niciodată la ele și nu trimiteți mesaje. IDNP și IDNO
> folosesc anul `900`, iar IBAN folosește banca `XX`, care nu ar trebui să existe, dar aceasta nu este o garanție.

## Limitări

- **Cifra de control a IDNP și IDNO nu este verificată.** Hotărârile Guvernului o menționează, dar nu explică cum se
  calculează, iar alt text oficial nu am găsit. O greșeală de tastare în interiorul numărului nu este observată.
- Codul fiscal al unei persoane sau organizații nu este întotdeauna IDNP sau IDNO, de exemplu la străinii fără IDNP.
  Nu faceți câmpul obligatoriu pentru toți.
- Dacă știți un IDNP eliberat care nu începe cu 2, deschideți un issue, dar fără numărul propriu-zis.
  Hotărârea în vigoare permite doar 2.
- La verificarea IBAN nu se verifică dacă există codul băncii. `bankName()` cunoaște lista BNM din 21 decembrie 2026;
  pentru schimbările ulterioare este nevoie de o versiune nouă a pachetului. Denumirea nu dovedește că banca are licență astăzi.
- Un curs salvat nu este cerut din nou timp de 30 de zile, deci o corectare ulterioară a BNM nu ar fi observată.
- Codul telefonului arată tipul numărului, nu operatorul. Numerele scurte, de exemplu 112, nu sunt acceptate.
- Planul de numerotație este cel în vigoare de la 1 ianuarie 2026. Codurile vechi care lipsesc din el sunt respinse.
- BNM nu garantează că serviciul său este mereu disponibil. Folosiți un cache.

De unde vine fiecare regulă: [docs/sources.md](docs/sources.md) (în engleză).

## Pachete asemănătoare

- [ihangan/laravel-moldova-exchange-rates](https://github.com/ihangan/laravel-moldova-exchange-rates): cursurile BNM în
  baza de date a unei aplicații Laravel, cu program de actualizare. Potrivit dacă aveți nevoie de istoricul cursurilor.
- [ihangan/laravel-moldova-cuatm](https://github.com/ihangan/laravel-moldova-cuatm): orașele și satele Moldovei.
- [osoian/bnm-rates](https://github.com/OsoianMarcel/bnm-rates): cursurile BNM pentru versiuni mai vechi de PHP.

## Dezvoltare

Vedeți [CONTRIBUTING.md](CONTRIBUTING.md) (în engleză). Este nevoie doar de Docker. Licența: [MIT](LICENSE).
