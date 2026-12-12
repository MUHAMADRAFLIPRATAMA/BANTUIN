<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class TermsVersionRequest extends FormRequest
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
            'nomor_versi' => ['required', 'string', 'max:30', 'unique:terms_version,nomor_versi'],
            'berlaku_dari' => ['required', 'date', 'after:now'],
            'ringkasan_perubahan' => ['required', 'string', 'min:10', 'max:2000'],
            'isi_markdown' => ['required', 'string', 'min:50'],
        ];
    }
}
