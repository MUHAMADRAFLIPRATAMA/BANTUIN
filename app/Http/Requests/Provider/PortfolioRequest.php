<?php

declare(strict_types=1);

namespace App\Http\Requests\Provider;

use Illuminate\Foundation\Http\FormRequest;

class PortfolioRequest extends FormRequest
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
            'judul' => ['required', 'string', 'min:3', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'jasa_id' => ['nullable', 'string', 'exists:jasa,public_id'],
            'foto' => ['required', 'file', 'max:'.(int) config('kampusjasa.uploads.service_photo_max_kb', 5120)],
        ];
    }
}
