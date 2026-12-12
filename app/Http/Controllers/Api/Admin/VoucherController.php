<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Enums\VoucherTipe;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VoucherRequest;
use App\Models\User;
use App\Models\Voucher;
use App\Services\AuditLogger;
use App\Support\ApiResponse;
use App\Support\Time;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VoucherController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): JsonResponse
    {
        $items = Voucher::query()->orderByDesc('id')->get();

        return ApiResponse::success($items->map(fn (Voucher $voucher): array => $this->payload($voucher))->all(), 'Daftar voucher.');
    }

    public function store(VoucherRequest $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $voucher = Voucher::create([
            'kode' => mb_strtoupper((string) $request->string('kode')),
            'tipe' => VoucherTipe::from((string) $request->string('tipe')),
            'nilai' => (int) $request->input('nilai'),
            'min_transaksi' => (int) ($request->input('min_transaksi') ?? 0),
            'kuota' => $request->input('kuota') === null ? null : (int) $request->input('kuota'),
            'terpakai' => 0,
            'berlaku_dari' => CarbonImmutable::parse((string) $request->string('berlaku_dari')),
            'berlaku_sampai' => CarbonImmutable::parse((string) $request->string('berlaku_sampai')),
            'aktif' => (bool) ($request->input('aktif') ?? true),
        ]);

        $this->audit->log('voucher.buat', 'voucher', $voucher->id, null, ['kode' => $voucher->kode], $admin);

        return ApiResponse::created($this->payload($voucher), 'Voucher dibuat.');
    }

    public function update(Request $request, Voucher $voucher): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $validated = $request->validate([
            'kode' => ['sometimes', 'string', 'min:3', 'max:40', 'alpha_dash', Rule::unique('voucher', 'kode')->ignore($voucher->id)],
            'tipe' => ['sometimes', 'in:nominal,persen'],
            'nilai' => ['sometimes', 'integer', 'min:1'],
            'min_transaksi' => ['sometimes', 'integer', 'min:0'],
            'kuota' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'berlaku_dari' => ['sometimes', 'date'],
            'berlaku_sampai' => ['sometimes', 'date'],
            'aktif' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['kode'])) {
            $validated['kode'] = mb_strtoupper($validated['kode']);
        }

        $voucher->fill($validated)->save();

        $this->audit->log('voucher.ubah', 'voucher', $voucher->id, null, ['kode' => $voucher->kode], $admin);

        return ApiResponse::success($this->payload($voucher), 'Voucher diperbarui.');
    }

    public function destroy(Request $request, Voucher $voucher): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $voucher->forceFill(['aktif' => false])->save();

        $this->audit->log('voucher.nonaktifkan', 'voucher', $voucher->id, ['aktif' => true], ['aktif' => false], $admin);

        return ApiResponse::success(null, 'Voucher dinonaktifkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Voucher $voucher): array
    {
        return [
            'id' => $voucher->public_id,
            'kode' => $voucher->kode,
            'tipe' => $voucher->tipe->value,
            'nilai' => (int) $voucher->nilai,
            'min_transaksi' => (int) $voucher->min_transaksi,
            'kuota' => $voucher->kuota,
            'terpakai' => (int) $voucher->terpakai,
            'berlaku_dari' => Time::toApi($voucher->berlaku_dari),
            'berlaku_sampai' => Time::toApi($voucher->berlaku_sampai),
            'aktif' => (bool) $voucher->aktif,
        ];
    }
}
