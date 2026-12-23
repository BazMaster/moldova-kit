<?php

declare(strict_types=1);

return [
    'idnp' => [
        'blank' => 'Câmpul :attribute nu poate fi gol.',
        'invalid_characters' => 'Câmpul :attribute trebuie să conțină doar cifre.',
        'wrong_length' => 'Câmpul :attribute trebuie să aibă 13 cifre.',
        'wrong_prefix' => 'Câmpul :attribute nu este un IDNP: un IDNP începe cu cifra 2.',
    ],
    'idno' => [
        'blank' => 'Câmpul :attribute nu poate fi gol.',
        'invalid_characters' => 'Câmpul :attribute trebuie să conțină doar cifre.',
        'wrong_length' => 'Câmpul :attribute trebuie să aibă 13 cifre.',
        'wrong_prefix' => 'Câmpul :attribute nu este un IDNO: un IDNO începe cu cifra 1.',
    ],
    'iban' => [
        'blank' => 'Câmpul :attribute nu poate fi gol.',
        'invalid_characters' => 'Câmpul :attribute trebuie să conțină doar litere latine și cifre.',
        'wrong_country' => 'Câmpul :attribute trebuie să fie un IBAN din Moldova, care începe cu MD.',
        'wrong_length' => 'Câmpul :attribute trebuie să aibă 24 de caractere.',
        'wrong_check_digits' => 'Câmpul :attribute conține o greșeală: cifrele de control nu corespund.',
    ],
    'phone' => [
        'blank' => 'Câmpul :attribute nu poate fi gol.',
        'invalid_characters' => 'Câmpul :attribute conține caractere nepermise într-un număr de telefon.',
        'wrong_country' => 'Câmpul :attribute trebuie să fie un număr de telefon din Moldova (+373).',
        'wrong_length' => 'Câmpul :attribute are un număr greșit de cifre.',
        'unallocated_prefix' => 'Câmpul :attribute începe cu un prefix care nu există în Moldova.',
        'not_mobile' => 'Câmpul :attribute trebuie să fie un număr de telefon mobil.',
    ],
];
