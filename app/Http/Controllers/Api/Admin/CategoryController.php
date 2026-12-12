<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Resources\KategoriResource;
use App\Models\Kategori;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): JsonResponse
    {
        $items = Kategori::query()
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        return ApiResponse::success(KategoriResource::collection($items)->resolve(), 'Daftar kategori.');
    }

    public function store(CategoryRequest $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $kategori = Kategori::create([
            'nama' => (string) $request->string('nama'),
            'ikon' => $request->input('ikon'),
            'urutan' => (int) ($request->input('urutan') ?? 0),
            'aktif' => (bool) ($request->input('aktif') ?? true),
        ]);

        $this->audit->log('kategori.buat', 'kategori', $kategori->id, null, $kategori->only(['nama', 'aktif']), $admin);

        return ApiResponse::created((new KategoriResource($kategori))->resolve(), 'Kategori dibuat.');
    }

    public function update(CategoryRequest $request, Kategori $kategori): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        $before = $kategori->only(['nama', 'ikon', 'urutan', 'aktif']);

        $kategori->fill($request->safe()->only(['nama', 'ikon', 'urutan', 'aktif']))->save();

        $this->audit->log('kategori.ubah', 'kategori', $kategori->id, $before, $kategori->only(['nama', 'ikon', 'urutan', 'aktif']), $admin);

        return ApiResponse::success((new KategoriResource($kategori))->resolve(), 'Kategori diperbarui.');
    }

    public function destroy(Request $request, Kategori $kategori): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $kategori->forceFill(['aktif' => false])->save();

        $this->audit->log('kategori.nonaktifkan', 'kategori', $kategori->id, ['aktif' => true], ['aktif' => false], $admin);

        return ApiResponse::success(null, 'Kategori dinonaktifkan.');
    }
}
