<?php

declare(strict_types=1);

/**
 * Shows every module and makes one request to BNM. Run it in this repository: php examples/demo.php
 * It ends with an error when there is no rate, so that the live check in GitHub Actions can fail.
 */

use BazMaster\MoldovaKit\Banking\Iban;
use BazMaster\MoldovaKit\Identity\Idno;
use BazMaster\MoldovaKit\Identity\Idnp;
use BazMaster\MoldovaKit\InvalidValue;
use BazMaster\MoldovaKit\Phone\Phone;
use BazMaster\MoldovaKit\Rates\Bnm;
use BazMaster\MoldovaKit\Rates\BnmClient;
use BazMaster\MoldovaKit\Rates\BnmUnavailable;
use BazMaster\MoldovaKit\Rates\RatesNotPublished;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;

require getcwd().'/vendor/autoload.php';

// The numbers below are invented.
echo 'IDNP 2900123456789       ', Idnp::isValid('2900123456789') ? 'valid format' : 'invalid', PHP_EOL;
echo 'IDNO 2900123456789       ', Idno::check('2900123456789')?->message() ?? 'valid format', PHP_EOL;

$iban = Iban::parse('md69aa123456789012345678');
echo 'IBAN                     ', $iban->format(), ', bank ', $iban->bankCode(), PHP_EOL;

try {
    Iban::parse('MD69AA123456789012345679');
} catch (InvalidValue $exception) {
    echo 'IBAN with a typo         ', $exception->getMessage(), PHP_EOL;
}

$phone = Phone::parse('060 123-456');
echo 'Phone 060 123-456        ', $phone, ', ', $phone->type()->value, PHP_EOL;

if (! class_exists(Client::class)) {
    exit('Exchange rates need an HTTP client: composer require guzzlehttp/guzzle'.PHP_EOL);
}

// A real application also passes a PSR-16 cache as the second argument.
$bnm = new Bnm(new BnmClient(new Client(['timeout' => 5, 'connect_timeout' => 5]), new HttpFactory));

try {
    $euro = $bnm->rate('EUR');
    echo "EUR on {$euro->date->format('d.m.Y')}        {$euro->value} MDL, 100 EUR = {$euro->toMdl(100)} MDL", PHP_EOL;
} catch (BnmUnavailable|RatesNotPublished $exception) {
    echo 'EUR                      ', $exception->getMessage(), PHP_EOL;
    exit(1);
}
