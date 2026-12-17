<?php

declare(strict_types=1);

namespace App\Http\Requests\Verification;

use Illuminate\Foundation\Http\FormRequest;

class SubmitVerificationRequest extends FormRequest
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
        $maxKb = (int) config('kampusjasa.uploads.ktm_max_kb', 5120);

        return [
            'foto_ktm' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKb],
            'foto_selfie' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKb],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'foto_ktm.required' => 'Foto KTM wajib diunggah.',
            'foto_selfie.required' => 'Foto selfie wajib diunggah.',
        ];
    }
}
