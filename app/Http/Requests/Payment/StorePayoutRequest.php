<?php

declare(strict_types=1);

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

class StorePayoutRequest extends FormRequest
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
            'rekening_id' => ['required', 'string', 'exists:rekening_penyedia,public_id'],
            'nominal' => ['required', 'integer', 'min:10000', 'max:1000000000'],
        ];
    }
}
