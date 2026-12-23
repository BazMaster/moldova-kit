<?php

declare(strict_types=1);

return [
    'idnp' => [
        'blank' => 'Поле :attribute не может быть пустым.',
        'invalid_characters' => 'Поле :attribute должно содержать только цифры.',
        'wrong_length' => 'Поле :attribute должно содержать 13 цифр.',
        'wrong_prefix' => 'Значение поля :attribute не похоже на IDNP: он начинается с цифры 2.',
    ],
    'idno' => [
        'blank' => 'Поле :attribute не может быть пустым.',
        'invalid_characters' => 'Поле :attribute должно содержать только цифры.',
        'wrong_length' => 'Поле :attribute должно содержать 13 цифр.',
        'wrong_prefix' => 'Значение поля :attribute не похоже на IDNO: он начинается с цифры 1.',
    ],
    'iban' => [
        'blank' => 'Поле :attribute не может быть пустым.',
        'invalid_characters' => 'Поле :attribute должно содержать только латинские буквы и цифры.',
        'wrong_country' => 'В поле :attribute нужен молдавский IBAN, он начинается с MD.',
        'wrong_length' => 'Поле :attribute должно содержать 24 символа.',
        'wrong_check_digits' => 'В поле :attribute ошибка: контрольные цифры не совпадают.',
    ],
    'phone' => [
        'blank' => 'Поле :attribute не может быть пустым.',
        'invalid_characters' => 'В поле :attribute есть символы, недопустимые в номере телефона.',
        'wrong_country' => 'В поле :attribute нужен номер телефона Молдовы (+373).',
        'wrong_length' => 'В поле :attribute неверное количество цифр.',
        'unallocated_prefix' => 'Номер в поле :attribute начинается с кода, которого нет в Молдове.',
        'not_mobile' => 'В поле :attribute нужен номер мобильного телефона.',
    ],
];
