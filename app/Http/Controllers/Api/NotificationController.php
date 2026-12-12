<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Notification\UpdateNotificationPreferenceRequest;
use App\Http\Resources\NotifikasiResource;
use App\Http\Resources\PreferensiNotifikasiResource;
use App\Models\Notifikasi;
use App\Models\PreferensiNotifikasi;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $query = Notifikasi::query()
            ->where('user_id', $user->id)
            ->orderByDesc('id');

        if ($request->boolean('belum_dibaca')) {
            $query->whereNull('dibaca_pada');
        }

        $paginator = $query->paginate(min(50, max(1, $request->integer('per_page', 20))));

        return ApiResponse::paginatedCollection($paginator, NotifikasiResource::class, 'Daftar notifikasi.');
    }

    public function unreadCount(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::success([
            'belum_dibaca' => Notifikasi::query()->where('user_id', $user->id)->whereNull('dibaca_pada')->count(),
        ], 'Jumlah notifikasi belum dibaca.');
    }

    public function read(Request $request, Notifikasi $notifikasi): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($notifikasi->user_id !== $user->id) {
            return ApiResponse::error('Notifikasi tidak ditemukan.', 404, 'NOT_FOUND');
        }

        if ($notifikasi->dibaca_pada === null) {
            $notifikasi->forceFill(['dibaca_pada' => now()])->save();
        }

        return ApiResponse::success((new NotifikasiResource($notifikasi))->resolve(), 'Notifikasi ditandai dibaca.');
    }

    public function readAll(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        Notifikasi::query()
            ->where('user_id', $user->id)
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);

        return ApiResponse::success(null, 'Semua notifikasi ditandai dibaca.');
    }

    public function preferences(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $items = PreferensiNotifikasi::query()->where('user_id', $user->id)->get();

        return ApiResponse::success(
            PreferensiNotifikasiResource::collection($items)->resolve(),
            'Preferensi notifikasi.',
        );
    }

    public function updatePreference(UpdateNotificationPreferenceRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $preference = $this->notifications->setPreference(
            $user,
            (string) $request->string('kanal'),
            (string) $request->string('tipe'),
            (bool) $request->boolean('aktif'),
        );

        return ApiResponse::success(
            (new PreferensiNotifikasiResource($preference))->resolve(),
            'Preferensi notifikasi diperbarui.',
        );
    }
}
