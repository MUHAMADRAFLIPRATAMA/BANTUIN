<?php

declare(strict_types=1);

namespace App\Http\Requests\Provider;

use Illuminate\Foundation\Http\FormRequest;

class PublishServiceRequest extends FormRequest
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
            'pernyataan_bukan_terlarang' => ['required', 'accepted'],
            'pernyataan_keahlian' => ['required', 'accepted'],
            'pernyataan_bersedia_diverifikasi' => ['required', 'accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pernyataan_bukan_terlarang.accepted' => 'Anda harus menyatakan jasa bukan layanan terlarang.',
            'pernyataan_keahlian.accepted' => 'Anda harus menyatakan memiliki keahlian yang diklaim.',
            'pernyataan_bersedia_diverifikasi.accepted' => 'Anda harus bersedia diverifikasi.',
        ];
    }
}
