<?php

declare(strict_types=1);

namespace App\Http\Requests;

use BazMaster\MoldovaKit\Banking\Iban;
use BazMaster\MoldovaKit\Laravel\Rules\ValidIban;
use BazMaster\MoldovaKit\Laravel\Rules\ValidPhone;
use BazMaster\MoldovaKit\Phone\Phone;
use Illuminate\Foundation\Http\FormRequest;

final class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Replace this with the authorization check for your application.
        return true;
    }

    /** @return array<string, array<int, string|ValidIban|ValidPhone>> */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', new ValidPhone],
            'iban' => ['required', 'string', new ValidIban],
        ];
    }

    /** @return array{phone: string, iban: string} */
    public function normalizedContact(): array
    {
        /** @var array{phone: string, iban: string} $data */
        $data = $this->validated();

        return [
            'phone' => (string) Phone::parse($data['phone']),
            'iban' => (string) Iban::parse($data['iban']),
        ];
    }
}
