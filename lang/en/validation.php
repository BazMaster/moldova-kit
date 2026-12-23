<?php

declare(strict_types=1);

return [
    'idnp' => [
        'blank' => 'The :attribute must not be empty.',
        'invalid_characters' => 'The :attribute must contain only digits.',
        'wrong_length' => 'The :attribute must have 13 digits.',
        'wrong_prefix' => 'The :attribute is not an IDNP: an IDNP starts with 2.',
    ],
    'idno' => [
        'blank' => 'The :attribute must not be empty.',
        'invalid_characters' => 'The :attribute must contain only digits.',
        'wrong_length' => 'The :attribute must have 13 digits.',
        'wrong_prefix' => 'The :attribute is not an IDNO: an IDNO starts with 1.',
    ],
    'iban' => [
        'blank' => 'The :attribute must not be empty.',
        'invalid_characters' => 'The :attribute must contain only Latin letters and digits.',
        'wrong_country' => 'The :attribute must be a Moldovan IBAN that starts with MD.',
        'wrong_length' => 'The :attribute must have 24 characters.',
        'wrong_check_digits' => 'The :attribute contains a mistake: the check digits do not match.',
    ],
    'phone' => [
        'blank' => 'The :attribute must not be empty.',
        'invalid_characters' => 'The :attribute contains characters that are not allowed in a phone number.',
        'wrong_country' => 'The :attribute must be a phone number of Moldova (+373).',
        'wrong_length' => 'The :attribute has the wrong number of digits.',
        'unallocated_prefix' => 'The :attribute starts with a code that does not exist in Moldova.',
        'not_mobile' => 'The :attribute must be a mobile number.',
    ],
];
