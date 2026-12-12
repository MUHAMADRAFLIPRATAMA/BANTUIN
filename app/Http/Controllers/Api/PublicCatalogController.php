<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\JasaDetailResource;
use App\Http\Resources\JasaResource;
use App\Http\Resources\PortofolioResource;
use App\Http\Resources\ProviderPublicResource;
use App\Models\Jasa;
use App\Models\Portofolio;
use App\Models\User;
use App\Services\ServiceCatalogService;
use App\Support\ApiResponse;
use App\Support\Time;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PublicCatalogController extends Controller
{
    public function __construct(private readonly ServiceCatalogService $catalog) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'harga_min' => ['nullable', 'integer', 'min:0'],
            'harga_max' => ['nullable', 'integer', 'min:0'],
            'rating_min' => ['nullable', 'numeric', 'between:0,5'],
            'jarak_max' => ['nullable', 'numeric', 'between:0.1,50'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'titik_temu' => ['nullable', 'string', 'exists:titik_temu,public_id'],
            'tersedia_hari_ini' => ['nullable', 'boolean'],
            'terverifikasi' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'string', Rule::in(['relevansi', 'harga_asc', 'harga_desc', 'rating_desc', 'jarak', 'terlaris'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $paginator = $this->catalog->search($filters);

        return ApiResponse::paginatedCollection($paginator, JasaResource::class, 'Hasil pencarian jasa.');
    }

    public function show(Jasa $jasa): JsonResponse
    {
        $profile = $jasa->penyedia->penyediaProfil;

        if (
            ! $jasa->status->isPubliclyVisible()
            || $profile === null
            || $profile->status_verifikasi->value !== 'terverifikasi'
            || $profile->mode_libur
        ) {
            return ApiResponse::error('Jasa tidak ditemukan.', 404, 'NOT_FOUND');
        }

        $jasa = $this->catalog->detail($jasa);

        return ApiResponse::success(
            (new JasaDetailResource($jasa))->resolve(),
            'Detail jasa.',
        );
    }

    public function suggestions(Request $request): JsonResponse
    {
        $request->validate(['q' => ['required', 'string', 'min:2', 'max:60']]);

        $suggestions = $this->catalog->suggestions((string) $request->query('q'));

        return ApiResponse::success($suggestions, 'Saran kata kunci.');
    }

    public function availability(Request $request, Jasa $jasa): JsonResponse
    {
        $validated = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $date = isset($validated['tanggal'])
            ? Time::fromWib($validated['tanggal'].' 00:00:00')
            : now()->setTimezone((string) config('kampusjasa.display_timezone'));

        return ApiResponse::success(
            $this->catalog->availability($jasa, $date),
            'Ketersediaan jasa pada tanggal terpilih.',
        );
    }

    public function provider(User $user): JsonResponse
    {
        if (! $user->punya_peran_penyedia || $user->penyediaProfil === null) {
            return ApiResponse::error('Penyedia tidak ditemukan.', 404, 'NOT_FOUND');
        }

        $user->load([
            'penyediaProfil',
            'jasa' => fn ($query) => $query->tampilPublik()->with(['kategori', 'foto', 'penyedia.penyediaProfil']),
        ]);

        $portofolio = Portofolio::query()
            ->where('penyedia_id', $user->id)
            ->orderBy('urutan')
            ->get();

        $user->setRelation('portofolio', $portofolio);

        $payload = (new ProviderPublicResource($user))->resolve();
        $payload['portofolio'] = PortofolioResource::collection($portofolio)->resolve();

        return ApiResponse::success($payload, 'Profil publik penyedia.');
    }
}
