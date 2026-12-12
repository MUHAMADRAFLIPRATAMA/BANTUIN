<?php

declare(strict_types=1);

namespace App\Http\Requests\Dispute;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDisputeRequest extends FormRequest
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
            'alasan_kategori' => ['required', 'string', Rule::in([
                'pekerjaan_tidak_sesuai',
                'tidak_selesai',
                'keterlambatan',
                'komunikasi_buruk',
                'lainnya',
            ])],
            'kronologi' => ['required', 'string', 'min:20', 'max:5000'],
            'bukti' => ['nullable', 'array', 'max:10'],
            'bukti.*' => ['file', 'max:'.(int) config('kampusjasa.uploads.dispute_file_max_kb', 10240)],
        ];
    }
}
