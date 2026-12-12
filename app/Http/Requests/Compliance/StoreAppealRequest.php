<?php

declare(strict_types=1);

namespace App\Http\Requests\Compliance;

use Illuminate\Foundation\Http\FormRequest;

class StoreAppealRequest extends FormRequest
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
            'sanksi_id' => ['required', 'string', 'exists:sanksi,public_id'],
            'alasan' => ['required', 'string', 'min:20', 'max:5000'],
        ];
    }
}
