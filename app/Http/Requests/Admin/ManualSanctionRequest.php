<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\SanctionLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManualSanctionRequest extends FormRequest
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
            'tingkat' => ['required', Rule::enum(SanctionLevel::class)],
            'alasan' => ['required', 'string', 'min:10', 'max:2000'],
            'sampai' => ['nullable', 'date', 'after:now'],
        ];
    }
}
