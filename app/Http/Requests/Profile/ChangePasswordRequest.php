<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ChangePasswordRequest extends FormRequest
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
            'current_password' => ['nullable', 'string', 'max:255', 'required_without:confirmation_kode'],
            'confirmation_kode' => ['nullable', 'digits:6', 'required_without:current_password'],
            'password' => ['required', 'string', 'confirmed', Password::min(10)->uncompromised()],
        ];
    }
}
