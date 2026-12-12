<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ForbiddenRuleRequest extends FormRequest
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
            'kategori' => ['required', 'string', 'min:3', 'max:80'],
            'kata_kunci' => ['required', 'string', 'min:2', 'max:2000'],
            'aktif' => ['nullable', 'boolean'],
        ];
    }
}
