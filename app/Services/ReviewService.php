<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\BusinessException;
use App\Models\Jasa;
use App\Models\PenyediaProfil;
use App\Models\Pesanan;
use App\Models\Ulasan;
use App\Models\User;
use App\Support\TextSanitizer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Ulasan dan reputasi: hanya untuk pesanan DITUTUP yang dibayar via gateway,
 * satu ulasan per pesanan, terkunci setelah 24 jam (FR-I01..I08, BR-12).
 */
final class ReviewService
{
    public function __construct(
        private readonly FileStorageService $files,
        private readonly NotificationService $notifications,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{rating: int, komentar?: string|null, tags?: array<int, string>|null}  $data
     */
    public function create(Pesanan $pesanan, User $user, array $data, ?UploadedFile $foto = null): Ulasan
    {
        if ($pesanan->user_id !== $user->id) {
            throw BusinessException::forbidden('Hanya pembeli dapat memberi ulasan.');
        }

        if ($pesanan->status !== OrderStatus::Ditutup) {
            throw new BusinessException('Ulasan hanya dapat dibuat setelah pesanan ditutup.', 'ORDER_NOT_CLOSED', 422);
        }

        if ($pesanan->status_bayar !== PaymentStatus::Berhasil) {
            throw new BusinessException('Ulasan hanya untuk pesanan yang dibayar melalui gateway.', 'PAYMENT_NOT_ELIGIBLE', 422);
        }

        $transaksi = $pesanan->transaksi;

        if ($transaksi === null || $transaksi->vendor === 'manual') {
            throw new BusinessException('Ulasan hanya untuk pesanan yang dibayar melalui gateway.', 'PAYMENT_NOT_ELIGIBLE', 422);
        }

        if (Ulasan::query()->where('pesanan_id', $pesanan->id)->exists()) {
            throw new BusinessException('Pesanan ini sudah memiliki ulasan.', 'REVIEW_EXISTS', 409);
        }

        $rating = (int) $data['rating'];

        if ($rating < 1 || $rating > 5) {
            throw new BusinessException('Rating harus antara 1 sampai 5.', 'INVALID_RATING', 422);
        }

        $path = null;

        if ($foto !== null) {
            $path = $this->files->storeImage(
                $foto,
                'reviews/'.$pesanan->public_id,
                (int) config('kampusjasa.uploads.service_photo_max_kb', 5120),
            );
        }

        return DB::transaction(function () use ($pesanan, $user, $data, $rating, $path): Ulasan {
            $ulasan = Ulasan::create([
                'pesanan_id' => $pesanan->id,
                'penulis_id' => $user->id,
                'rating' => $rating,
                'komentar' => TextSanitizer::clean($data['komentar'] ?? null, 5000),
                'foto_path' => $path,
                'tags' => $data['tags'] ?? null,
            ]);

            $this->recomputeProvider($pesanan->penyedia_id);

            $this->notifications->notify(
                $pesanan->penyedia,
                'ulasan',
                'Ulasan Baru',
                'Anda menerima ulasan bintang '.$rating.' untuk pesanan '.$pesanan->kode.'.',
                ['pesanan_id' => $pesanan->public_id],
            );

            $this->audit->log('ulasan.buat', 'ulasan', $ulasan->id, null, ['rating' => $rating], $user);

            return $ulasan;
        });
    }

    /**
     * @param  array{rating?: int, komentar?: string|null, tags?: array<int, string>|null}  $data
     */
    public function update(Ulasan $ulasan, User $user, array $data, ?UploadedFile $foto = null): Ulasan
    {
        if ($ulasan->penulis_id !== $user->id) {
            throw BusinessException::forbidden('Ulasan bukan milik Anda.');
        }

        $window = (int) config('kampusjasa.orders.review_edit_window_hours', 24);

        if ($ulasan->created_at->addHours($window)->isPast()) {
            throw new BusinessException('Ulasan tidak dapat diubah setelah 24 jam.', 'REVIEW_LOCKED', 422);
        }

        if (isset($data['rating']) && ((int) $data['rating'] < 1 || (int) $data['rating'] > 5)) {
            throw new BusinessException('Rating harus antara 1 sampai 5.', 'INVALID_RATING', 422);
        }

        return DB::transaction(function () use ($ulasan, $data, $foto): Ulasan {
            $path = $ulasan->foto_path;

            if ($foto !== null) {
                $newPath = $this->files->storeImage(
                    $foto,
                    'reviews/'.$ulasan->pesanan->public_id,
                    (int) config('kampusjasa.uploads.service_photo_max_kb', 5120),
                );
                $this->files->delete($path);
                $path = $newPath;
            }

            $ulasan->fill([
                'rating' => isset($data['rating']) ? (int) $data['rating'] : $ulasan->rating,
                'komentar' => array_key_exists('komentar', $data)
                    ? TextSanitizer::clean($data['komentar'], 5000)
                    : $ulasan->komentar,
                'tags' => array_key_exists('tags', $data) ? $data['tags'] : $ulasan->tags,
                'foto_path' => $path,
            ])->save();

            $this->recomputeProvider($ulasan->pesanan->penyedia_id);

            return $ulasan;
        });
    }

    public function reply(Ulasan $ulasan, User $provider, string $balasan): Ulasan
    {
        $pesanan = $ulasan->pesanan;

        if ($pesanan->penyedia_id !== $provider->id) {
            throw BusinessException::forbidden('Hanya penyedia pesanan ini yang dapat membalas.');
        }

        if ($ulasan->balasan !== null) {
            throw new BusinessException('Ulasan hanya dapat dibalas satu kali.', 'REVIEW_ALREADY_REPLIED', 422);
        }

        $ulasan->forceFill([
            'balasan' => TextSanitizer::clean($balasan, 2000),
            'dibalas_pada' => now(),
        ])->save();

        $this->notifications->notify(
            $pesanan->user,
            'ulasan',
            'Balasan Penyedia',
            'Penyedia membalas ulasan Anda untuk pesanan '.$pesanan->kode.'.',
            ['pesanan_id' => $pesanan->public_id],
        );

        return $ulasan;
    }

    public function hide(Ulasan $ulasan, User $admin, string $reason): Ulasan
    {
        $ulasan->forceFill([
            'disembunyikan' => true,
            'alasan_sembunyi' => $reason,
        ])->save();

        $this->recomputeProvider($ulasan->pesanan->penyedia_id);

        $this->audit->log('ulasan.sembunyikan', 'ulasan', $ulasan->id, null, ['alasan' => $reason], $admin);

        return $ulasan;
    }

    /**
     * @return Collection<int, Ulasan>
     */
    public function forJasa(Jasa $jasa): Collection
    {
        return Ulasan::query()
            ->with('penulis')
            ->join('pesanan', 'pesanan.id', '=', 'ulasan.pesanan_id')
            ->where('pesanan.jasa_id', $jasa->id)
            ->where('ulasan.disembunyikan', false)
            ->orderByDesc('ulasan.created_at')
            ->select('ulasan.*')
            ->limit(50)
            ->get();
    }

    public function recomputeProvider(int $providerId): void
    {
        $query = Ulasan::query()
            ->join('pesanan', 'pesanan.id', '=', 'ulasan.pesanan_id')
            ->where('pesanan.penyedia_id', $providerId)
            ->where('ulasan.disembunyikan', false);

        $count = (clone $query)->count();
        $average = $count === 0 ? 0 : round((float) (clone $query)->avg('ulasan.rating'), 2);

        PenyediaProfil::query()->where('user_id', $providerId)->update([
            'rating_rata' => $average,
            'jumlah_ulasan' => $count,
        ]);
    }
}
