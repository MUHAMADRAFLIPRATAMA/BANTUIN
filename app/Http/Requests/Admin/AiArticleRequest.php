<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AiArticleRequest extends FormRequest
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
            'judul' => ['required', 'string', 'min:5', 'max:180'],
            'kategori' => ['required', 'string', 'max:60'],
            'isi_markdown' => ['required', 'string', 'min:20', 'max:20000'],
        ];
    }
}
