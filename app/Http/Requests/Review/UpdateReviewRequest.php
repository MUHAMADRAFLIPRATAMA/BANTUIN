<?php

declare(strict_types=1);

namespace App\Http\Requests\Review;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReviewRequest extends FormRequest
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
            'rating' => ['sometimes', 'integer', 'between:1,5'],
            'komentar' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'tags' => ['sometimes', 'nullable', 'array', 'max:5'],
            'tags.*' => ['string', 'max:30'],
            'foto' => ['sometimes', 'nullable', 'file', 'max:'.(int) config('kampusjasa.uploads.service_photo_max_kb', 5120)],
        ];
    }
}
