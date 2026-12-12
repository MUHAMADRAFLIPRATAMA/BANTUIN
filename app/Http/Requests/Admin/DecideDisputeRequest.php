<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\DisputeDecision;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideDisputeRequest extends FormRequest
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
            'keputusan' => ['required', Rule::enum(DisputeDecision::class)],
            'nominal' => ['nullable', 'integer', 'min:1'],
            'catatan' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }
}
