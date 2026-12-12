<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RestrictUserRequest extends FormRequest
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
            'status' => ['required', 'string', Rule::in(['ditangguhkan', 'diblokir'])],
            'alasan' => ['required', 'string', 'min:10', 'max:1000'],
            'sampai' => ['nullable', 'date', 'after:now'],
        ];
    }
}
