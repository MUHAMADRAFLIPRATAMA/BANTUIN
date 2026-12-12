<?php

declare(strict_types=1);

namespace App\Http\Requests\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreServiceRequestRequest extends FormRequest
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
            'judul' => ['required', 'string', 'min:5', 'max:150'],
            'deskripsi' => ['required', 'string', 'min:20', 'max:5000'],
            'kategori_id' => ['required', 'string', 'exists:kategori,public_id'],
            'anggaran' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'tenggat' => ['required', 'date', 'after:now'],
            'titik_temu_id' => ['nullable', 'string', 'exists:titik_temu,public_id'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'foto' => ['nullable', 'array', 'max:5'],
            'foto.*' => ['file', 'max:'.(int) config('kampusjasa.uploads.service_photo_max_kb', 5120)],
        ];
    }
}
