<?php

declare(strict_types=1);

namespace App\Http\Requests\Compliance;

use Illuminate\Foundation\Http\FormRequest;

class ReportViolationRequest extends FormRequest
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
            'terlapor_id' => ['required', 'string', 'exists:users,public_id'],
            'kategori' => ['required', 'string', 'max:60'],
            'uraian' => ['required', 'string', 'min:20', 'max:5000'],
            'bukti' => ['nullable', 'file', 'max:'.(int) config('kampusjasa.uploads.dispute_file_max_kb', 10240)],
        ];
    }
}
