<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\LiburRequest;
use App\Http\Requests\Provider\PortfolioRequest;
use App\Http\Requests\Provider\PublishServiceRequest;
use App\Http\Requests\Provider\StoreServiceRequest;
use App\Http\Requests\Provider\UpdateServiceRequest;
use App\Http\Resources\JasaDetailResource;
use App\Http\Resources\JasaResource;
use App\Http\Resources\PortofolioResource;
use App\Models\Jasa;
use App\Models\Portofolio;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\FileStorageService;
use App\Services\ServiceManagementService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProviderServiceController extends Controller
{
    public function __construct(
        private readonly ServiceManagementService $services,
        private readonly FileStorageService $files,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $paginator = Jasa::query()
            ->where('penyedia_id', $user->id)
            ->with(['kategori', 'foto', 'penyedia.penyediaProfil'])
            ->orderByDesc('created_at')
            ->paginate((int) ($filters['per_page'] ?? 20));

        return ApiResponse::paginatedCollection($paginator, JasaResource::class, 'Daftar jasa saya.');
    }

    public function show(Request $request, Jasa $jasa): JsonResponse
    {
        $this->authorize('view', $jasa);

        $jasa->load(['kategori', 'foto', 'opsi', 'jadwal', 'area.zona', 'area.titikTemu', 'penyedia.penyediaProfil']);

        return ApiResponse::success((new JasaDetailResource($jasa))->resolve(), 'Detail jasa.');
    }

    public function stats(Request $request, Jasa $jasa): JsonResponse
    {
        $this->authorize('view', $jasa);

        return ApiResponse::success($this->services->stats($jasa), 'Statistik jasa.');
    }

    public function store(StoreServiceRequest $request): JsonResponse
    {
        /** @var User $provider */
        $provider = $request->user();

        $jasa = $this->services->create(
            $provider,
            $this->payload($request),
            $request->file('foto', []),
        );

        $jasa->load(['kategori', 'foto', 'area.zona', 'area.titikTemu', 'penyedia.penyediaProfil']);

        return ApiResponse::created((new JasaDetailResource($jasa))->resolve(), 'Jasa dibuat sebagai draf.');
    }

    public function update(UpdateServiceRequest $request, Jasa $jasa): JsonResponse
    {
        $this->authorize('update', $jasa);

        $jasa = $this->services->update(
            $jasa,
            $this->updatePayload($request),
            $request->file('foto', []),
        );

        $jasa->load(['kategori', 'foto', 'opsi', 'jadwal', 'area.zona', 'area.titikTemu', 'penyedia.penyediaProfil']);

        return ApiResponse::success((new JasaDetailResource($jasa))->resolve(), 'Jasa diperbarui.');
    }

    public function publish(PublishServiceRequest $request, Jasa $jasa): JsonResponse
    {
        $this->authorize('update', $jasa);

        /** @var User $provider */
        $provider = $request->user();

        $this->audit->log('jasa.persetujuan_publikasi', 'jasa', $jasa->id, null, [
            'pernyataan_bukan_terlarang' => true,
            'pernyataan_keahlian' => true,
            'pernyataan_bersedia_diverifikasi' => true,
        ], $provider);

        $jasa = $this->services->publish($jasa);

        return ApiResponse::success(
            (new JasaResource($jasa->load(['kategori', 'foto', 'penyedia.penyediaProfil'])))->resolve(),
            'Jasa berhasil ditayangkan.',
        );
    }

    public function archive(Request $request, Jasa $jasa): JsonResponse
    {
        $this->authorize('delete', $jasa);

        $this->services->archive($jasa);

        return ApiResponse::success(null, 'Jasa diarsipkan. Riwayat pesanan tetap tersimpan.');
    }

    public function addPhotos(Request $request, Jasa $jasa): JsonResponse
    {
        $this->authorize('update', $jasa);

        $maxKb = (int) config('kampusjasa.uploads.service_photo_max_kb', 5120);

        $request->validate([
            'foto' => ['required', 'array', 'max:5'],
            'foto.*' => ['file', 'max:'.$maxKb],
        ]);

        $this->services->addPhotos($jasa, $request->file('foto', []));

        $jasa = $jasa->fresh()->load(['kategori', 'foto', 'penyedia.penyediaProfil']);

        return ApiResponse::success(
            (new JasaDetailResource($jasa))->resolve(),
            'Foto jasa diunggah.',
        );
    }

    public function deletePhoto(Request $request, Jasa $jasa, int $fotoId): JsonResponse
    {
        $this->authorize('update', $jasa);

        $foto = $jasa->foto()->whereKey($fotoId)->firstOrFail();

        $this->services->deletePhoto($jasa, $foto);

        return ApiResponse::success(null, 'Foto jasa dihapus.');
    }

    public function setLibur(LiburRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->services->setLibur($user, (bool) $request->boolean('mode_libur'));

        return ApiResponse::success(
            ['mode_libur' => (bool) $request->boolean('mode_libur')],
            'Mode libur diperbarui.',
        );
    }

    public function portfolioIndex(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $paginator = Portofolio::query()
            ->where('penyedia_id', $user->id)
            ->orderBy('urutan')
            ->paginate((int) ($filters['per_page'] ?? 20));

        return ApiResponse::paginatedCollection($paginator, PortofolioResource::class, 'Portofolio saya.');
    }

    public function portfolioStore(PortfolioRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $max = (int) config('kampusjasa.uploads.portfolio_max_items', 12);

        if (Portofolio::query()->where('penyedia_id', $user->id)->count() >= $max) {
            return ApiResponse::error(
                sprintf('Portofolio maksimal %d item.', $max),
                422,
                'PORTFOLIO_LIMIT',
            );
        }

        $jasaId = null;

        if ($request->filled('jasa_id')) {
            $jasa = Jasa::query()->where('public_id', (string) $request->string('jasa_id'))->first();

            if ($jasa === null || $jasa->penyedia_id !== $user->id) {
                return ApiResponse::error('Jasa tidak ditemukan.', 404, 'NOT_FOUND');
            }

            $jasaId = $jasa->id;
        }

        $path = $this->files->storeImage(
            $request->file('foto'),
            'portfolio/'.$user->public_id,
            (int) config('kampusjasa.uploads.service_photo_max_kb', 5120),
        );

        $item = Portofolio::create([
            'penyedia_id' => $user->id,
            'jasa_id' => $jasaId,
            'judul' => (string) $request->string('judul'),
            'deskripsi' => $request->input('deskripsi'),
            'foto' => $path,
            'urutan' => Portofolio::query()->where('penyedia_id', $user->id)->count(),
        ]);

        return ApiResponse::created((new PortofolioResource($item))->resolve(), 'Item portofolio ditambahkan.');
    }

    public function portfolioDestroy(Request $request, Portofolio $portofolio): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($portofolio->penyedia_id !== $user->id) {
            return ApiResponse::error('Item portofolio tidak ditemukan.', 404, 'NOT_FOUND');
        }

        $this->files->delete($portofolio->foto);
        $portofolio->delete();

        return ApiResponse::success(null, 'Item portofolio dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function updatePayload(UpdateServiceRequest $request): array
    {
        $data = [];

        foreach (['kategori_id', 'judul', 'deskripsi', 'harga', 'satuan', 'durasi_menit'] as $key) {
            if ($request->exists($key)) {
                $data[$key] = $request->input($key);
            }
        }

        if ($request->exists('harga_termasuk_biaya')) {
            $data['harga_termasuk_biaya'] = (bool) $request->boolean('harga_termasuk_biaya');
        }

        foreach (['opsi', 'jadwal', 'zona_ids', 'titik_temu_ids'] as $key) {
            if ($request->exists($key)) {
                $data[$key] = $request->input($key, []);
            }
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(StoreServiceRequest $request): array
    {
        return [
            'kategori_id' => (string) $request->string('kategori_id'),
            'judul' => (string) $request->string('judul'),
            'deskripsi' => (string) $request->string('deskripsi'),
            'harga' => (int) $request->input('harga'),
            'satuan' => $request->input('satuan'),
            'durasi_menit' => (int) $request->input('durasi_menit'),
            'harga_termasuk_biaya' => (bool) $request->boolean('harga_termasuk_biaya'),
            'opsi' => $request->input('opsi', []),
            'jadwal' => $request->input('jadwal', []),
            'zona_ids' => $request->input('zona_ids', []),
            'titik_temu_ids' => $request->input('titik_temu_ids', []),
        ];
    }
}
