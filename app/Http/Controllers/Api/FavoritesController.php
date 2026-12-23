<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\JasaResource;
use App\Models\Favorit;
use App\Models\Jasa;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoritesController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $paginator = Jasa::query()
            ->tampilPublik()
            ->whereIn('jasa.id', Favorit::query()->select('jasa_id')->where('user_id', $user->id))
            ->with(['kategori', 'foto', 'penyedia.penyediaProfil'])
            ->orderByDesc('jasa.created_at')
            ->paginate((int) ($filters['per_page'] ?? 20));

        return ApiResponse::paginatedCollection($paginator, JasaResource::class, 'Daftar jasa favorit.');
    }

    public function store(Request $request, Jasa $jasa): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Favorit::query()->firstOrCreate([
            'user_id' => $user->id,
            'jasa_id' => $jasa->id,
        ]);

        return ApiResponse::success(null, 'Jasa ditambahkan ke favorit.');
    }

    public function destroy(Request $request, Jasa $jasa): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Favorit::query()
            ->where('user_id', $user->id)
            ->where('jasa_id', $jasa->id)
            ->delete();

        return ApiResponse::success(null, 'Jasa dihapus dari favorit.');
    }
}
