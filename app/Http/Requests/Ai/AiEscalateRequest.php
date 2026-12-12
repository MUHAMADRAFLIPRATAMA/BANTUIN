<?php

declare(strict_types=1);

namespace App\Http\Requests\Ai;

use App\Enums\AiIntent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AiEscalateRequest extends FormRequest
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
            'conversation_id' => ['required', 'string', 'exists:ai_conversation,public_id'],
            'kategori' => ['required', 'string', Rule::in(array_map(
                static fn (AiIntent $intent): string => $intent->value,
                AiIntent::cases(),
            ))],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
