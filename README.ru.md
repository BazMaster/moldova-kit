# Moldova Kit

[English](README.md) | [Română](README.ro.md) | **Русский**

[![CI](https://github.com/BazMaster/moldova-kit/actions/workflows/ci.yml/badge.svg)](https://github.com/BazMaster/moldova-kit/actions/workflows/ci.yml)

Всё, что нужно PHP-приложению для работы в Молдове: IDNP и IDNO, банковские счета, телефоны и официальные курсы валют в одном маленьком пакете.

Выполните это в своём проекте. В пустой папке сначала запустите `composer init -n`.

```bash
composer require bazmaster/moldova-kit guzzlehttp/guzzle
```

```php
Idnp::isValid('2900123456789');               // true
Iban::parse('md69aa123456789012345678');      // MD69AA123456789012345678
Phone::parse('060 123-456')->type();          // PhoneType::Mobile, хранится как +37360123456
$bnm->rate('EUR')->toMdl('100');              // сумма в леях строкой, по официальному курсу на сегодня
```

Вывод [examples/demo.php](examples/demo.php), запуск 23 декабря 2026 года:

```text
IDNP 2900123456789       valid format
IDNO 2900123456789       it starts with the wrong digit
IBAN                     MD69 AA12 3456 7890 1234 5678, bank AA
IBAN with a typo         Invalid IBAN: its check digits do not match.
Phone 060 123-456        +37360123456, mobile
EUR on 23.12.2026        20.0789 MDL, 100 EUR = 2007.89 MDL
```

> **Верный формат не доказывает, что человек, компания, счёт или номер телефона существует.**
> Пакет только находит значения, которые точно неверны. Все номера на этой странице вымышлены.

Классы лежат в `BazMaster\MoldovaKit`: `Identity\Idnp`, `Identity\Idno`, `Banking\Iban`, `Phone\Phone`, `Phone\PhoneType`,
`Rates\Bnm`, `Reason`. Все строки `use` есть в демо.

Нужен PHP 8.3 или новее. Laravel 12 и 13 поддерживаются, но не обязательны.

Попробовали? [Напишите, что получилось](https://github.com/BazMaster/moldova-kit/issues/10). Хватит одной строки, даже если вы остановились на первом шаге.

## IDNP, IDNO, IBAN и телефоны

У `Idnp`, `Idno`, `Iban` и `Phone` одни и те же четыре метода:

```php
use BazMaster\MoldovaKit\Banking\Iban;
use BazMaster\MoldovaKit\InvalidValue;

Iban::isValid($input);   // bool
Iban::check($input);     // null или причина, например Reason::WrongCheckDigits
Iban::tryParse($input);  // Iban или null

try {
    $iban = Iban::parse($input);
} catch (InvalidValue $exception) {
    $exception->reason;        // Reason::WrongCheckDigits
    $exception->getMessage();  // "Invalid IBAN: its check digits do not match."
}
```

Значение нужно передавать строкой.
В сообщении никогда нет отклонённого значения, поэтому личные данные не попадут в логи.
Для хранения берите `(string) $iban` или `$iban->value`: это значение в едином виде.

| Класс | Что проверяется | Дополнительные методы |
|---|---|---|
| `Identity\Idnp` | 13 цифр, первая 2 | |
| `Identity\Idno` | 13 цифр, первая 1 | |
| `Banking\Iban` | `MD`, 24 символа, контрольные цифры. Пробелы и строчные буквы допустимы | `format()`, `bankCode()`, `bankName()`, `accountNumber()` |
| `Phone\Phone` | Код и длина по Национальному плану нумерации 2026 года | `type()`, `isMobile()`, `isLandline()`, `formatInternational()`, `formatNational()` |

`Phone` понимает `+373 60 123 456`, `0037360123456`, `37360123456`, `060123456` и `60123456`
и всегда хранит `+37360123456`.

`$iban->bankName()` возвращает официальное румынское название по [списку BNM](docs/sources.md#names-of-banks), например
`BC "Moldindconbank" S.A.` для кода `ML`. В списке есть и платёжные компании, и Государственное казначейство.
Неизвестный код даёт `null`, а IBAN остаётся верным. У переименованного банка новое название; закрытый банк, который BNM убрал из списка, даёт `null`.

## Курсы Национального банка Молдовы

Кэш в этом примере: `composer require symfony/cache`. Подойдёт и любой другой кэш PSR-16.

```php
use BazMaster\MoldovaKit\Rates\Bnm;
use BazMaster\MoldovaKit\Rates\BnmClient;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\Cache\Psr16Cache;

$cache = new Psr16Cache(new FilesystemAdapter);
$client = new BnmClient(new Client(['timeout' => 5]), new HttpFactory);
$bnm = new Bnm($client, $cache); // кэш PSR-16; его можно не указывать, но смотрите ниже

$rate = $bnm->rate('EUR', new DateTimeImmutable('2026-12-20'));

$rate->value;          // леи за $rate->nominal единиц, строка
$rate->nominal;        // для EUR 1, но для некоторых валют 10 или 100
$rate->perUnit();      // леи за одну единицу
$rate->toMdl('19.99'); // из валюты в леи; fromMdl() переводит обратно
$rate->date;           // день курса, DateTimeImmutable
$rate->isStale;        // true: BNM не ответил, это последний известный курс, смотрите date
```

| Ситуация | Результат |
|---|---|
| Выходной или праздник | Курс, который действует в этот день, как его отдаёт BNM |
| BNM не ответил на запрос за сегодня или прошлый день, в кэше есть курс не старше 10 дней | Этот курс и `isStale = true`. **Сообщите об этом пользователям** |
| BNM не ответил, в кэше нет подходящего курса | `BnmUnavailable` |
| У BNM нет курса на этот день, например на будущий, и в кэше нет подходящего | `RatesNotPublished` |
| Нет такой валюты | `UnknownCurrency` |

Эти исключения лежат в `BazMaster\MoldovaKit\Rates`. Перехватывайте их: сбой возможен при любом вызове.

При сбое первый вызов за каждый день ждёт столько, сколько указано в вашем HTTP-клиенте. Если есть кэш, следующие вызовы
за тот же день 60 секунд не обращаются к BNM.

Без кэша каждый вызов обращается к BNM, а при сбое нет последнего известного курса.
Если дата указана, важен только календарный день, как он записан в её часовом поясе. Без даты берётся сегодняшний день в Молдове.
Суммы передаются строками с точкой, например `1250.50`, не float. Запись `1250,50` отклоняется. Округление одно, половина вверх; второй аргумент задаёт число знаков после запятой.

## Laravel

Сервис-провайдер подключается сам, курсы хранятся в кэше приложения по умолчанию.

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

Сообщения этих правил есть на английском, румынском и русском, язык берётся из настроек приложения.
Свои правила, например `required`, Laravel переводит отдельно.
Правила проверяют значение, но не меняют его: сохраняйте `(string) Phone::parse($value)`.

Для запроса формы скопируйте [ContactRequest.php](examples/laravel/ContactRequest.php) в
`app/Http/Requests`. Метод `rules()` проверяет данные, а `normalizedContact()` возвращает значения для сохранения.
Замените `authorize()` проверкой прав в вашем приложении. В контроллере укажите тип запроса:

```php
use App\Http\Requests\ContactRequest;
use App\Models\Contact;

public function store(ContactRequest $request): Contact
{
    return Contact::create($request->normalizedContact());
}
```

Пример предполагает, что модель `Contact` разрешает массовое присваивание полей `phone` и `iban`. Верный формат
не подтверждает существование номера или счёта.

```bash
php artisan vendor:publish --tag=moldova-kit-config   # время ожидания, кэш, пауза после сбоя
php artisan vendor:publish --tag=moldova-kit-lang     # сообщения
```

### Загрузка курсов до прихода посетителей

```bash
php artisan moldova-kit:rates              # сегодняшний день в Молдове
php artisan moldova-kit:rates 2026-12-22   # другой день
```

```text
Rates for 2026-12-22: 40 currencies.
```

Команда кладёт курсы в кэш. Если BNM не ответил, у него нет курсов на этот день или известны только старые, она
выводит сообщение и возвращает код завершения 1. Неверная дата даёт код 2. Запускайте её по расписанию:

```php
// routes/console.php
use Illuminate\Support\Facades\Schedule;

Schedule::command('moldova-kit:rates')->hourly();
```

Первый успешный запуск за день обращается к BNM, следующие находят курсы в кэше. После сбоя следующий запуск пробует
снова, если меньше чем за 60 секунд до него не было другого неудачного запроса. [Планировщик Laravel](https://laravel.com/docs/scheduling#running-the-scheduler) должен быть запущен, а кэш должен
быть общим с веб-приложением: `array` и `null` ничего не хранят между запросами, и команда этого не замечает.

## Значения для тестов

```php
use BazMaster\MoldovaKit\Testing\FakeData;

$fake = new FakeData(seed: 42); // одно и то же число даёт одни и те же значения
$fake->idnp();
$fake->idno();
$fake->iban();
$fake->mobile();
$fake->landline();
```

Чтобы проверить курсы без BNM, передайте в `BnmClient` поддельный клиент PSR-18, например Guzzle с `MockHandler`.
В Laravel зарегистрируйте в контейнере свой `BnmClient`.

> **Созданный номер может случайно принадлежать настоящему человеку.** Чаще всего это возможно с телефонами: в Молдове
> нет номеров, выделенных для примеров. Никогда не звоните на них и не отправляйте сообщения. В IDNP и IDNO стоит год
> `900`, а в IBAN банк `XX`: таких быть не должно, но это не гарантия.

## Ограничения

- **Контрольная цифра IDNP и IDNO не проверяется.** Постановления правительства её упоминают, но не объясняют, как её
  считать, а другого официального текста мы не нашли. Опечатка внутри номера останется незамеченной.
- Налоговый код человека или организации не всегда IDNP или IDNO, например у иностранцев без IDNP.
  Не делайте это поле обязательным для всех.
- Если вы знаете о выданном IDNP, который начинается не с 2, откройте issue, но сам номер не указывайте.
  Действующее постановление допускает только 2.
- При проверке IBAN не проверяется, существует ли код банка. `bankName()` знает список BNM от 21 декабря 2026 года;
  для более поздних изменений нужна новая версия пакета. Название не доказывает, что у банка сегодня есть лицензия.
- Сохранённый курс 30 дней не запрашивается снова, поэтому более позднее исправление BNM останется незамеченным.
- Код телефона показывает тип номера, а не оператора. Короткие номера, например 112, не принимаются.
- План нумерации действует с 1 января 2026 года. Старые коды, которых в нём нет, отклоняются.
- BNM не обещает, что его сервис всегда доступен. Используйте кэш.

Откуда взято каждое правило: [docs/sources.md](docs/sources.md) (на английском).

## Похожие пакеты

- [ihangan/laravel-moldova-exchange-rates](https://github.com/ihangan/laravel-moldova-exchange-rates): курсы BNM в базе
  данных приложения Laravel, с расписанием. Подойдёт, если нужна история курсов в таблице.
- [ihangan/laravel-moldova-cuatm](https://github.com/ihangan/laravel-moldova-cuatm): города и сёла Молдовы.
- [osoian/bnm-rates](https://github.com/OsoianMarcel/bnm-rates): курсы BNM для старых версий PHP.

## Разработка

Смотрите [CONTRIBUTING.md](CONTRIBUTING.md) (на английском). Нужен только Docker. Лицензия: [MIT](LICENSE).
