<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ManualPaymentRequest extends FormRequest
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
            'referensi' => ['nullable', 'string', 'max:120'],
            'catatan' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }
}
