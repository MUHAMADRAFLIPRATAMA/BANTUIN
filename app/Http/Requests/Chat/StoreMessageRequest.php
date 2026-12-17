<?php

declare(strict_types=1);

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

class StoreMessageRequest extends FormRequest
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
        $maxKb = (int) config('kampusjasa.uploads.chat_image_max_kb', 5120);

        return [
            'isi' => ['nullable', 'string', 'max:5000', 'required_without:lampiran'],
            'lampiran' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:'.$maxKb, 'required_without:isi'],
        ];
    }
}
