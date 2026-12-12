<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AiTopicRequest extends FormRequest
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
            'topik' => ['required', 'string', 'min:2', 'max:120'],
            'aktif' => ['required', 'boolean'],
            'alasan' => ['nullable', 'string', 'max:500'],
        ];
    }
}
