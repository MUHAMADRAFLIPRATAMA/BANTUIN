<?php

declare(strict_types=1);

namespace App\Http\Requests\Ai;

use App\Enums\AiFeedbackValue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AiFeedbackRequest extends FormRequest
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
            'message_id' => ['required', 'string', 'exists:ai_message,public_id'],
            'nilai' => ['required', Rule::enum(AiFeedbackValue::class)],
            'komentar' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
