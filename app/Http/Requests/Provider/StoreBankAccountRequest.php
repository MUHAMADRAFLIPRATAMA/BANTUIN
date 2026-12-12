<?php

declare(strict_types=1);

namespace App\Http\Requests\Provider;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'bank' => ['required', 'string', 'min:3', 'max:60'],
            'nomor' => ['required', 'string', 'regex:/^[0-9]{6,30}$/'],
            'nama_pemilik' => ['required', 'string', 'min:3', 'max:120'],
            'kanal' => ['required', 'string', Rule::in(['email', 'whatsapp'])],
            'otp' => ['required', 'digits:6'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nomor.regex' => 'Nomor rekening harus berupa 6 sampai 30 digit angka.',
        ];
    }
}
