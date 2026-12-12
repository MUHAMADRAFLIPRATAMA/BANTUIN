<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class VerifyBankAccountRequest extends FormRequest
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
            'setuju' => ['required', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'paksa_cocok' => ['nullable', 'boolean'],
        ];
    }
}
