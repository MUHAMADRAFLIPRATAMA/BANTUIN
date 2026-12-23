<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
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
            'nama' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'no_whatsapp' => ['required', 'string', 'regex:/^(\+?62|0)8[1-9][0-9]{6,11}$/'],
            'password' => ['required', 'string', 'confirmed', 'max:255', 'regex:/[A-Z]/', Password::min(10)->uncompromised()],
            'terms_version_id' => ['required', 'string', 'exists:terms_version,public_id'],
            'setuju' => ['required', 'accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Email sudah terdaftar.',
            'no_whatsapp.regex' => 'Nomor WhatsApp tidak valid. Gunakan format 08xxxxxxxxxx.',
            'setuju.accepted' => 'Anda harus menyetujui Syarat dan Ketentuan.',
        ];
    }
}
