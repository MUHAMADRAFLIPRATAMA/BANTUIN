<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;

class RescheduleRequest extends FormRequest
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
            'jadwal_baru' => ['required', 'date', 'after:now'],
            'alasan' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }
}
