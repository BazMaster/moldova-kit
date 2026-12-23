<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit;

/**
 * Why a value was rejected. The string values are also the translation keys of the Laravel layer.
 */
enum Reason: string
{
    case Blank = 'blank';
    case InvalidCharacters = 'invalid_characters';
    case WrongLength = 'wrong_length';
    case WrongPrefix = 'wrong_prefix';
    case WrongCountry = 'wrong_country';
    case WrongCheckDigits = 'wrong_check_digits';
    case UnallocatedPrefix = 'unallocated_prefix';

    public function message(): string
    {
        return match ($this) {
            self::Blank => 'the value is empty',
            self::InvalidCharacters => 'it contains characters that are not allowed',
            self::WrongLength => 'it has the wrong length',
            self::WrongPrefix => 'it starts with the wrong digit',
            self::WrongCountry => 'it does not belong to Moldova',
            self::WrongCheckDigits => 'its check digits do not match',
            self::UnallocatedPrefix => 'its prefix is not in the national numbering plan',
        };
    }
}
