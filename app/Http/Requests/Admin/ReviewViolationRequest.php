<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\SanctionLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewViolationRequest extends FormRequest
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
            'terbukti' => ['required', 'boolean'],
            'catatan' => ['required', 'string', 'min:5', 'max:2000'],
            'sanksi_tingkat' => ['nullable', Rule::enum(SanctionLevel::class)],
            'sanksi_sampai' => ['nullable', 'date', 'after:now'],
        ];
    }
}
