<?php

declare(strict_types=1);

namespace App\Http\Requests\Terms;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcceptTermsRequest extends FormRequest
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
            'terms_version_id' => ['required', 'string', 'exists:terms_version,public_id'],
            'konteks' => ['nullable', 'string', Rule::in(['registrasi', 'pesanan_pertama', 'publikasi_jasa', 'pencairan', 'pembaruan'])],
        ];
    }
}
