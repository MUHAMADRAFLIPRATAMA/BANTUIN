<?php

declare(strict_types=1);

namespace App\Http\Requests\Ai;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AiChatRequest extends FormRequest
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
            'pesan' => ['required', 'string', 'min:1', 'max:2000'],
            'conversation_id' => ['nullable', 'string', 'exists:ai_conversation,public_id'],
            'pesanan_id' => ['nullable', 'string', 'exists:pesanan,public_id'],
            'kanal' => ['nullable', 'string', Rule::in(['web', 'pwa'])],
            'scenario' => ['nullable', 'string', Rule::in(['normal', 'refund_promise', 'leak_prompt', 'failure'])],
        ];
    }
}
