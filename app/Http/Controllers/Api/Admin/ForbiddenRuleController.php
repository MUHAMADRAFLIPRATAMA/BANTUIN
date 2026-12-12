<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ForbiddenRuleRequest;
use App\Http\Resources\LayananTerlarangResource;
use App\Models\LayananTerlarang;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ForbiddenRuleController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): JsonResponse
    {
        $items = LayananTerlarang::query()->orderBy('kategori')->get();

        return ApiResponse::success(LayananTerlarangResource::collection($items)->resolve(), 'Daftar layanan terlarang.');
    }

    public function store(ForbiddenRuleRequest $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $rule = LayananTerlarang::create([
            'kategori' => (string) $request->string('kategori'),
            'kata_kunci' => (string) $request->string('kata_kunci'),
            'aktif' => (bool) ($request->input('aktif') ?? true),
        ]);

        $this->audit->log('layanan_terlarang.buat', 'layanan_terlarang', $rule->id, null, $rule->only(['kategori', 'kata_kunci', 'aktif']), $admin);

        return ApiResponse::created((new LayananTerlarangResource($rule))->resolve(), 'Aturan layanan terlarang dibuat.');
    }

    public function update(ForbiddenRuleRequest $request, LayananTerlarang $layananTerlarang): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        $before = $layananTerlarang->only(['kategori', 'kata_kunci', 'aktif']);

        $layananTerlarang->fill($request->safe()->only(['kategori', 'kata_kunci', 'aktif']))->save();

        $this->audit->log('layanan_terlarang.ubah', 'layanan_terlarang', $layananTerlarang->id, $before, $layananTerlarang->only(['kategori', 'kata_kunci', 'aktif']), $admin);

        return ApiResponse::success((new LayananTerlarangResource($layananTerlarang))->resolve(), 'Aturan diperbarui.');
    }

    public function destroy(Request $request, LayananTerlarang $layananTerlarang): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $layananTerlarang->forceFill(['aktif' => false])->save();

        $this->audit->log('layanan_terlarang.nonaktifkan', 'layanan_terlarang', $layananTerlarang->id, ['aktif' => true], ['aktif' => false], $admin);

        return ApiResponse::success(null, 'Aturan dinonaktifkan.');
    }
}
