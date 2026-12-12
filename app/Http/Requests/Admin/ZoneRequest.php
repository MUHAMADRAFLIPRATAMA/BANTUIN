<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ZoneRequest extends FormRequest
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
            'nama' => ['required', 'string', 'min:2', 'max:120'],
            'tipe' => ['nullable', 'string', 'max:40'],
            'pusat_lat' => ['required', 'numeric', 'between:-90,90'],
            'pusat_lng' => ['required', 'numeric', 'between:-180,180'],
            'radius_m' => ['required', 'integer', 'min:100', 'max:50000'],
            'aktif' => ['nullable', 'boolean'],
        ];
    }
}
