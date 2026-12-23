# Moldova Kit

[English](README.md) | [Română](README.ro.md) | **Русский**

[![CI](https://github.com/BazMaster/moldova-kit/actions/workflows/ci.yml/badge.svg)](https://github.com/BazMaster/moldova-kit/actions/workflows/ci.yml)

Всё, что нужно PHP-приложению для работы в Молдове: IDNP и IDNO, банковские счета, телефоны и официальные курсы валют в одном маленьком пакете.

```bash
composer config repositories.moldova-kit vcs https://github.com/BazMaster/moldova-kit
composer require bazmaster/moldova-kit guzzlehttp/guzzle
```

```php
Idnp::isValid('2900123456789');               // true
Iban::parse('md69aa123456789012345678');      // MD69AA123456789012345678
Phone::parse('060 123-456')->type();          // PhoneType::Mobile, хранится как +37360123456
$bnm->rate('EUR')->toMdl('100');              // сумма в леях строкой, по официальному курсу на сегодня
```

> **Верный формат не доказывает, что человек, компания, счёт или номер телефона существует.**
> Пакет только находит значения, которые точно неверны. Все номера на этой странице вымышлены.

Нужен PHP 8.3 или новее. Laravel 12 и 13 поддерживаются, но не обязательны.
Пакета пока нет на Packagist, поэтому нужна первая команда.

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

В сообщении никогда нет отклонённого значения, поэтому личные данные не попадут в логи.
Для хранения берите `(string) $iban` или `$iban->value`: это значение в едином виде.

| Класс | Что проверяется | Дополнительные методы |
|---|---|---|
| `Identity\Idnp` | 13 цифр, первая 2 | |
| `Identity\Idno` | 13 цифр, первая 1 | |
| `Banking\Iban` | `MD`, 24 символа, контрольные цифры. Пробелы и строчные буквы допустимы | `format()`, `bankCode()`, `accountNumber()` |
| `Phone\Phone` | Код и длина по Национальному плану нумерации 2026 года | `type()`, `isMobile()`, `isLandline()`, `formatInternational()`, `formatNational()` |

`Phone` понимает `+373 60 123 456`, `0037360123456`, `37360123456`, `060123456` и `60123456`
и всегда хранит `+37360123456`.

## Курсы Национального банка Молдовы

```php
use BazMaster\MoldovaKit\Rates\Bnm;
use BazMaster\MoldovaKit\Rates\BnmClient;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;

$client = new BnmClient(new Client(['timeout' => 5]), new HttpFactory);
$bnm = new Bnm($client, $cache); // $cache: любой кэш PSR-16; он не обязателен, но смотрите ниже

$rate = $bnm->rate('EUR', new DateTimeImmutable('2026-12-20'));

$rate->value;          // леи за $rate->nominal единиц, строка
$rate->nominal;        // для EUR 1, но для некоторых валют 10 или 100
$rate->perUnit();      // леи за одну единицу
$rate->toMdl('19.99'); // из валюты в леи; fromMdl() переводит обратно
$rate->date;           // день курса
$rate->isStale;        // true: BNM не ответил, это последний известный курс, смотрите date
```

| Ситуация | Результат |
|---|---|
| Выходной или праздник | Курс, который действует в этот день, как его отдаёт BNM |
| BNM не ответил, в кэше есть курс не старше 10 дней | Этот курс и `isStale = true`. **Сообщите об этом пользователям** |
| BNM не ответил, кэш пуст | `BnmUnavailable` |
| BNM не опубликовал курс на этот день, например на будущий | `RatesNotPublished` |
| Нет такой валюты | `UnknownCurrency` |

Без кэша каждый вызов обращается к BNM, а при сбое нет последнего известного курса.
Если дата указана, важен только календарный день, как он записан в её часовом поясе. Без даты берётся сегодняшний день в Молдове.
Суммы передаются строками, не float. Округление одно, половина вверх; второй аргумент задаёт число знаков после запятой.

## Laravel

Сервис-провайдер подключается сам, курсы хранятся в основном кэше приложения.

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

Сообщения есть на английском, румынском и русском, язык берётся из настроек приложения.
Правила проверяют значение, но не меняют его: сохраняйте `(string) Phone::parse($value)`.

```bash
php artisan vendor:publish --tag=moldova-kit-config   # время ожидания, кэш, пауза после сбоя
php artisan vendor:publish --tag=moldova-kit-lang     # сообщения
```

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

> **Созданный номер может случайно принадлежать настоящему человеку.** Вероятнее всего это для телефонов: в Молдове
> нет номеров, выделенных для примеров. Никогда не звоните на них и не отправляйте сообщения. В IDNP и IDNO стоит год
> `900`, а в IBAN банк `XX`: таких быть не должно, но это не гарантия.

## Ограничения

- **Контрольная цифра IDNP и IDNO не проверяется.** Постановления правительства её упоминают, но не объясняют, как её
  считать, а другого официального текста мы не нашли. Опечатка внутри номера останется незамеченной.
- Налоговый код человека или организации не всегда IDNP или IDNO, например у иностранцев без IDNP.
  Не делайте это поле обязательным для всех.
- Если вы знаете о выданном IDNP, который начинается не с 2, откройте issue, но сам номер не указывайте.
  Действующее постановление допускает только 2.
- При проверке IBAN не проверяется, существует ли код банка.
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
