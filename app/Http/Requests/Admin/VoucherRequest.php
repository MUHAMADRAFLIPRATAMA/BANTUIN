<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VoucherRequest extends FormRequest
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
            'kode' => ['required', 'string', 'min:3', 'max:40', 'alpha_dash'],
            'tipe' => ['required', Rule::in(['nominal', 'persen'])],
            'nilai' => ['required', 'integer', 'min:1'],
            'min_transaksi' => ['nullable', 'integer', 'min:0'],
            'kuota' => ['nullable', 'integer', 'min:1'],
            'berlaku_dari' => ['required', 'date'],
            'berlaku_sampai' => ['required', 'date', 'after:berlaku_dari'],
            'aktif' => ['nullable', 'boolean'],
        ];
    }
}
