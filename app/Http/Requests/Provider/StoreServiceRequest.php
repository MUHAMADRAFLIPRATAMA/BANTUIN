<?php

declare(strict_types=1);

namespace App\Http\Requests\Provider;

use App\Enums\SatuanHarga;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceRequest extends FormRequest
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
        $photoMaxKb = (int) config('kampusjasa.uploads.service_photo_max_kb', 5120);
        $photosMax = (int) config('kampusjasa.uploads.service_photos_max', 5);

        return [
            'kategori_id' => ['required', 'string', 'exists:kategori,public_id'],
            'judul' => ['required', 'string', 'min:5', 'max:150'],
            'deskripsi' => ['required', 'string', 'min:20', 'max:5000'],
            'harga' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'satuan' => ['required', Rule::enum(SatuanHarga::class)],
            'durasi_menit' => ['required', 'integer', 'min:15', 'max:1440'],
            'harga_termasuk_biaya' => ['nullable', 'boolean'],
            'opsi' => ['nullable', 'array', 'max:20'],
            'opsi.*.nama' => ['required', 'string', 'max:100'],
            'opsi.*.harga_tambahan' => ['required', 'integer', 'min:0', 'max:100000000'],
            'jadwal' => ['nullable', 'array', 'max:21'],
            'jadwal.*.hari' => ['required', 'integer', 'between:1,7'],
            'jadwal.*.jam_mulai' => ['required', 'date_format:H:i'],
            'jadwal.*.jam_selesai' => ['required', 'date_format:H:i', 'after:jadwal.*.jam_mulai'],
            'jadwal.*.kuota' => ['required', 'integer', 'min:1', 'max:100'],
            'zona_ids' => ['nullable', 'array', 'max:10'],
            'zona_ids.*' => ['string', 'exists:zona_layanan,public_id'],
            'titik_temu_ids' => ['nullable', 'array', 'max:50'],
            'titik_temu_ids.*' => ['string', 'exists:titik_temu,public_id'],
            'foto' => ['nullable', 'array', 'max:'.$photosMax],
            'foto.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$photoMaxKb],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jadwal.*.jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'harga.min' => 'Harga jasa minimal Rp1.000.',
        ];
    }
}
