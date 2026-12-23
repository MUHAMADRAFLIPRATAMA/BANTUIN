<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Order\CancelOrderRequest;
use App\Http\Requests\Order\FinishOrderRequest;
use App\Http\Requests\Order\RejectOrderRequest;
use App\Http\Requests\Order\RescheduleRequest;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Resources\PerubahanJadwalResource;
use App\Http\Resources\PesananDetailResource;
use App\Http\Resources\PesananResource;
use App\Models\Jasa;
use App\Models\PerubahanJadwal;
use App\Models\Pesanan;
use App\Models\User;
use App\Services\Orders\OrderService;
use App\Services\Payment\ReceiptService;
use App\Services\RescheduleService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $filters = $request->validate([
            'peran' => ['nullable', 'string', Rule::in(['user', 'penyedia'])],
            'status' => ['nullable', 'string', Rule::in(array_map(
                static fn (OrderStatus $status): string => $status->value,
                OrderStatus::cases(),
            ))],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Pesanan::query()
            ->with(['jasa', 'penyedia.penyediaProfil', 'user', 'titikTemu'])
            ->orderByDesc('created_at');

        $peran = $filters['peran'] ?? null;

        if ($peran === 'penyedia') {
            $query->where('penyedia_id', $user->id);
        } elseif ($peran === 'user') {
            $query->where('user_id', $user->id);
        } else {
            $query->where(function ($builder) use ($user): void {
                $builder->where('user_id', $user->id)->orWhere('penyedia_id', $user->id);
            });
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['dari'])) {
            $query->where('created_at', '>=', $filters['dari']);
        }

        if (isset($filters['sampai'])) {
            $query->where('created_at', '<=', $filters['sampai']);
        }

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 20));

        return ApiResponse::paginatedCollection($paginator, PesananResource::class, 'Daftar pesanan.');
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $jasa = Jasa::query()->where('public_id', (string) $request->string('jasa_id'))->firstOrFail();
        $jasa->load('penyedia.penyediaProfil');

        $pesanan = $this->orders->createFromService($user, $jasa, [
            'jadwal_mulai' => (string) $request->string('jadwal_mulai'),
            'titik_temu_id' => (string) $request->string('titik_temu_id'),
            'opsi_ids' => array_map('intval', (array) $request->input('opsi_ids', [])),
            'catatan' => $request->input('catatan'),
            'voucher_code' => $request->input('voucher_code'),
            'alamat' => $request->input('alamat'),
        ], $request->file('foto', []));

        $pesanan->load([
            'jasa',
            'penyedia.penyediaProfil',
            'user',
            'titikTemu',
            'opsi',
            'foto',
            'log',
            'perubahanJadwals.pengaju',
            'ulasan.penulis',
            'sengketa.pengaju',
            'sengketa.bukti',
        ]);

        return ApiResponse::created((new PesananDetailResource($pesanan))->resolve(), 'Pesanan dibuat dan menunggu konfirmasi penyedia.');
    }

    public function show(Request $request, Pesanan $pesanan): JsonResponse
    {
        $this->authorize('view', $pesanan);

        $pesanan->load([
            'jasa',
            'penyedia.penyediaProfil',
            'user',
            'titikTemu',
            'opsi',
            'foto',
            'log',
            'perubahanJadwals.pengaju',
            'ulasan.penulis',
            'sengketa.pengaju',
            'sengketa.bukti',
        ]);

        return ApiResponse::success((new PesananDetailResource($pesanan))->resolve(), 'Detail pesanan.');
    }

    public function accept(Request $request, Pesanan $pesanan): JsonResponse
    {
        $this->authorize('act', $pesanan);
        /** @var User $user */
        $user = $request->user();

        $pesanan = $this->orders->accept($pesanan, $user);

        return $this->detailResponse($pesanan, 'Pesanan diterima. Menunggu pembayaran pembeli.');
    }

    public function reject(RejectOrderRequest $request, Pesanan $pesanan): JsonResponse
    {
        $this->authorize('act', $pesanan);
        /** @var User $user */
        $user = $request->user();

        $pesanan = $this->orders->reject($pesanan, $user, (string) $request->string('alasan'));

        return $this->detailResponse($pesanan, 'Pesanan ditolak dengan alasan tercatat.');
    }

    public function start(Request $request, Pesanan $pesanan): JsonResponse
    {
        $this->authorize('act', $pesanan);
        /** @var User $user */
        $user = $request->user();

        $pesanan = $this->orders->startWork($pesanan, $user);

        return $this->detailResponse($pesanan, 'Pekerjaan ditandai dimulai.');
    }

    public function finish(FinishOrderRequest $request, Pesanan $pesanan): JsonResponse
    {
        $this->authorize('act', $pesanan);
        /** @var User $user */
        $user = $request->user();

        $pesanan = $this->orders->finishWork($pesanan, $user, $request->file('foto'));

        return $this->detailResponse($pesanan, 'Pekerjaan ditandai selesai.');
    }

    public function confirm(Request $request, Pesanan $pesanan): JsonResponse
    {
        $this->authorize('act', $pesanan);
        /** @var User $user */
        $user = $request->user();

        $pesanan = $this->orders->confirm($pesanan, $user);

        return $this->detailResponse($pesanan, 'Pesanan ditutup. Terima kasih.');
    }

    public function cancel(CancelOrderRequest $request, Pesanan $pesanan): JsonResponse
    {
        $this->authorize('act', $pesanan);

        /** @var User $user */
        $user = $request->user();

        $role = $pesanan->penyedia_id === $user->id ? 'penyedia' : 'user';

        $pesanan = $this->orders->cancel($pesanan, $user, $role, (string) $request->string('alasan'));

        return $this->detailResponse($pesanan, 'Pesanan dibatalkan sesuai matriks pembatalan.');
    }

    public function receipt(Request $request, Pesanan $pesanan, ReceiptService $receipts): Response
    {
        $this->authorize('view', $pesanan);

        return $receipts->render($pesanan);
    }

    public function reschedule(RescheduleRequest $request, Pesanan $pesanan, RescheduleService $reschedule): JsonResponse
    {
        $this->authorize('act', $pesanan);

        /** @var User $user */
        $user = $request->user();

        $perubahan = $reschedule->propose(
            $pesanan,
            $user,
            (string) $request->string('jadwal_baru'),
            (string) $request->string('alasan'),
        );

        return ApiResponse::created(
            (new PerubahanJadwalResource($perubahan))->resolve(),
            'Pengajuan perubahan jadwal dikirim dan menunggu persetujuan pihak lain.',
        );
    }

    public function approveReschedule(
        Request $request,
        Pesanan $pesanan,
        PerubahanJadwal $perubahan,
        RescheduleService $reschedule,
    ): JsonResponse {
        $this->authorize('act', $pesanan);

        /** @var User $user */
        $user = $request->user();

        $perubahan = $reschedule->approve($pesanan, $perubahan, $user);

        return ApiResponse::success(
            (new PerubahanJadwalResource($perubahan))->resolve(),
            $perubahan->status === 'disetujui'
                ? 'Perubahan jadwal disetujui kedua pihak dan berlaku.'
                : 'Persetujuan Anda tercatat.',
        );
    }

    public function rejectReschedule(
        Request $request,
        Pesanan $pesanan,
        PerubahanJadwal $perubahan,
        RescheduleService $reschedule,
    ): JsonResponse {
        $this->authorize('act', $pesanan);

        /** @var User $user */
        $user = $request->user();

        $perubahan = $reschedule->reject($pesanan, $perubahan, $user);

        return ApiResponse::success(
            (new PerubahanJadwalResource($perubahan))->resolve(),
            'Pengajuan perubahan jadwal ditolak.',
        );
    }

    private function detailResponse(Pesanan $pesanan, string $message): JsonResponse
    {
        $pesanan->load([
            'jasa',
            'penyedia.penyediaProfil',
            'user',
            'titikTemu',
            'opsi',
            'foto',
            'log',
            'perubahanJadwals.pengaju',
            'ulasan.penulis',
            'sengketa.pengaju',
            'sengketa.bukti',
        ]);

        return ApiResponse::success((new PesananDetailResource($pesanan))->resolve(), $message);
    }
}
