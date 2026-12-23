<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;

class VerifyEmailChangeRequest extends FormRequest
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
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'kode' => ['required', 'digits:6'],
            'current_password' => ['nullable', 'string', 'max:255', 'required_without:confirmation_kode'],
            'confirmation_kode' => ['nullable', 'digits:6', 'required_without:current_password'],
        ];
    }
}
