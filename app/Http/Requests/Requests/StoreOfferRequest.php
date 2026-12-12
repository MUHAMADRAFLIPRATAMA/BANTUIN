<?php

declare(strict_types=1);

namespace App\Http\Requests\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOfferRequest extends FormRequest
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
            'harga' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'durasi_menit' => ['required', 'integer', 'min:15', 'max:43200'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
