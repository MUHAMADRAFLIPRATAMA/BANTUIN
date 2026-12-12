<?php

declare(strict_types=1);

namespace App\Http\Requests\Notification;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateNotificationPreferenceRequest extends FormRequest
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
            'kanal' => ['required', 'string', Rule::in(['in_app', 'email', 'whatsapp'])],
            'tipe' => ['required', 'string', 'max:60'],
            'aktif' => ['required', 'boolean'],
        ];
    }
}
