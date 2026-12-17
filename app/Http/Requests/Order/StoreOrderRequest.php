<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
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
            'jasa_id' => ['required', 'string', 'exists:jasa,public_id'],
            'jadwal_mulai' => ['required', 'date', 'after:now'],
            'titik_temu_id' => ['required', 'string', 'exists:titik_temu,public_id'],
            'opsi_ids' => ['nullable', 'array', 'max:20'],
            'opsi_ids.*' => ['integer', 'exists:jasa_opsi,id'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'voucher_code' => ['nullable', 'string', 'max:40', 'exists:voucher,kode'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'foto' => ['nullable', 'array', 'max:5'],
            'foto.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.(int) config('kampusjasa.uploads.service_photo_max_kb', 5120)],
        ];
    }
}
