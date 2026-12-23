<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Phone;

use BazMaster\MoldovaKit\Reason;
use BazMaster\MoldovaKit\Value;
use LogicException;

/**
 * Phone number of Moldova, stored as +373 and the national number.
 *
 * Accepts +373..., 00373..., 373..., 0... and the national number alone, with the usual separators.
 * The 0 in +373 (0) 60... is dropped, because no national number starts with 0.
 * Short numbers such as 112 are not accepted: they cannot be written in the +373 form.
 * A valid number does not prove that the number is in use.
 */
final readonly class Phone extends Value
{
    private const string COUNTRY_CODE = '373';

    private const array SEPARATORS = [
        ' ', "\u{00A0}", "\u{202F}", "\t", "\r", "\n", '-', "\u{2011}", "\u{2013}", '.', '(', ')', '/',
        // Invisible marks of text direction. Some phones and chats add them to a copied number.
        "\u{200E}", "\u{202A}", "\u{202C}", "\u{2068}", "\u{2069}",
    ];

    public function type(): PhoneType
    {
        return NumberingPlan::typeOf($this->national())
            ?? throw new LogicException('A checked number always has a type.');
    }

    public function isMobile(): bool
    {
        return $this->type() === PhoneType::Mobile;
    }

    public function isLandline(): bool
    {
        return $this->type() === PhoneType::Landline;
    }

    /** For people abroad and for links: +373 60 123 456 */
    public function formatInternational(): string
    {
        return '+'.self::COUNTRY_CODE.' '.$this->grouped();
    }

    /** For calls inside Moldova: 060 123 456 */
    public function formatNational(): string
    {
        return '0'.$this->grouped();
    }

    protected static function label(): string
    {
        return 'phone number';
    }

    protected static function normalize(string $input): string
    {
        $number = str_replace(self::SEPARATORS, '', $input);

        if ($number === '') {
            return '';
        }

        if (str_starts_with($number, '00')) {
            $number = '+'.substr($number, 2);
        }

        // 373 is also the code of a town, so a short number that starts with it is a national one.
        if (str_starts_with($number, self::COUNTRY_CODE) && strlen($number) >= 11) {
            $number = '+'.$number;
        }

        if (str_starts_with($number, '+'.self::COUNTRY_CODE)) {
            $number = substr($number, strlen('+'.self::COUNTRY_CODE));
        } elseif ($number[0] === '+') {
            return $number;
        }

        return '+'.self::COUNTRY_CODE.preg_replace('/^0/', '', $number);
    }

    protected static function findProblem(string $value): ?Reason
    {
        $digits = substr($value, 1);

        if (! ctype_digit($digits)) {
            return Reason::InvalidCharacters;
        }

        if (! str_starts_with($digits, self::COUNTRY_CODE)) {
            return Reason::WrongCountry;
        }

        $national = substr($digits, strlen(self::COUNTRY_CODE));
        $length = strlen($national);

        if ($length < 8 || $length > 9) {
            return Reason::WrongLength;
        }

        $type = NumberingPlan::typeOf($national);

        if ($type === null) {
            return Reason::UnallocatedPrefix;
        }

        return $length === NumberingPlan::lengthFor($type) ? null : Reason::WrongLength;
    }

    /** The number without the country code: 60123456 */
    private function national(): string
    {
        return substr($this->value, strlen('+'.self::COUNTRY_CODE));
    }

    private function grouped(): string
    {
        $national = $this->national();
        $prefix = (string) NumberingPlan::prefixOf($national);
        $subscriber = substr($national, strlen($prefix));

        return $prefix.' '.substr($subscriber, 0, -3).' '.substr($subscriber, -3);
    }
}
