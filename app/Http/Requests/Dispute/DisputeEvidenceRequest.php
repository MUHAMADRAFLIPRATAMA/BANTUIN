<?php

declare(strict_types=1);

namespace App\Http\Requests\Dispute;

use Illuminate\Foundation\Http\FormRequest;

class DisputeEvidenceRequest extends FormRequest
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
            'bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:'.(int) config('kampusjasa.uploads.dispute_file_max_kb', 10240)],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }
}
