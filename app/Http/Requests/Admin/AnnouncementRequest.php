<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnnouncementRequest extends FormRequest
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
            'judul' => ['required', 'string', 'min:3', 'max:160'],
            'isi' => ['required', 'string', 'min:10', 'max:5000'],
            'segmen' => ['required', Rule::in(['semua', 'penyedia', 'pemesan', 'pesanan_aktif'])],
        ];
    }
}
