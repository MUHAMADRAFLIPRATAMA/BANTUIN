<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StaticContentRequest extends FormRequest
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
            'kunci' => ['required', 'string', 'min:2', 'max:60', 'alpha_dash'],
            'judul' => ['required', 'string', 'min:3', 'max:160'],
            'isi_markdown' => ['required', 'string', 'min:10', 'max:50000'],
            'aktif' => ['nullable', 'boolean'],
        ];
    }
}
