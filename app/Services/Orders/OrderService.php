<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OfferStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundType;
use App\Enums\RequestStatus;
use App\Enums\ServiceStatus;
use App\Enums\VerificationStatus;
use App\Exceptions\BusinessException;
use App\Models\JadwalJasa;
use App\Models\Jasa;
use App\Models\JasaArea;
use App\Models\Penawaran;
use App\Models\PenyediaProfil;
use App\Models\Pesanan;
use App\Models\PesananFoto;
use App\Models\PesananOpsi;
use App\Models\TitikTemu;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Escrow\EscrowService;
use App\Services\FileStorageService;
use App\Services\Payment\RefundService;
use App\Services\TermsService;
use App\Services\VoucherService;
use App\Support\Geo;
use App\Support\Settings;
use App\Support\Time;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Pembuatan dan pengelolaan pesanan (Modul F) dengan validasi zona, jadwal,
 * kuota, dan mesin status.
 */
final class OrderService
{
    public function __construct(
        private readonly OrderStateMachine $state,
        private readonly OrderCodeGenerator $codes,
        private readonly OrderPricingService $pricing,
        private readonly CancellationPolicy $cancellation,
        private readonly FileStorageService $files,
        private readonly TermsService $terms,
        private readonly AuditLogger $audit,
        private readonly EscrowService $escrow,
        private readonly RefundService $refunds,
        private readonly VoucherService $vouchers,
    ) {}

    /**
     * @param  array{jadwal_mulai: string, titik_temu_id: string, opsi_ids?: array<int, int>, catatan?: string|null, alamat?: string|null}  $data
     * @param  array<int, UploadedFile>  $photos
     */
    public function createFromService(User $user, Jasa $jasa, array $data, array $photos = []): Pesanan
    {
        $this->assertCanOrder($user, $jasa);
        $this->assertNoOutstandingDebt($user);

        $scheduleAt = $this->parseSchedule((string) $data['jadwal_mulai']);
        $titik = $this->resolveMeetingPoint((string) $data['titik_temu_id']);

        $this->assertServiceArea($jasa, $titik);
        $this->assertScheduleSlot($jasa, $scheduleAt);
        $this->assertQuotaAvailable($jasa, $scheduleAt);

        $pricing = $this->pricing->calculate($jasa, array_map('intval', $data['opsi_ids'] ?? []));

        $voucherResult = $this->vouchers->validate(
            isset($data['voucher_code']) ? (string) $data['voucher_code'] : null,
            $pricing['harga_jasa'],
            $pricing['total'],
        );

        $pricing['diskon'] = $voucherResult['diskon'];
        $pricing['total'] = $pricing['harga_jasa'] + $pricing['biaya_tambahan'] + $pricing['biaya_layanan'] - $pricing['diskon'];

        return DB::transaction(function () use ($user, $jasa, $data, $photos, $scheduleAt, $titik, $pricing, $voucherResult): Pesanan {
            $pesanan = Pesanan::create([
                'kode' => $this->codes->generate(),
                'user_id' => $user->id,
                'penyedia_id' => $jasa->penyedia_id,
                'jasa_id' => $jasa->id,
                'kategori_id' => $jasa->kategori_id,
                'titik_temu_id' => $titik->id,
                'jadwal_mulai' => $scheduleAt,
                'alamat' => $data['alamat'] ?? null,
                'catatan' => $data['catatan'] ?? null,
                'harga_jasa' => $pricing['harga_jasa'],
                'biaya_tambahan' => $pricing['biaya_tambahan'],
                'biaya_layanan' => $pricing['biaya_layanan'],
                'diskon' => $pricing['diskon'],
                'total' => $pricing['total'],
                'status' => OrderStatus::MenungguKonfirmasi,
                'status_bayar' => PaymentStatus::Menunggu,
                'komisi_persen' => $pricing['komisi_persen'],
                'mdr_bearer' => $pricing['mdr_bearer'],
                'terms_version_id' => $this->terms->current()?->id,
                'kadaluarsa_konfirmasi_pada' => now()->addMinutes((int) config('kampusjasa.orders.provider_response_minutes', 15)),
            ]);

            foreach ($pricing['opsi'] as $opsi) {
                PesananOpsi::create([
                    'pesanan_id' => $pesanan->id,
                    'jasa_opsi_id' => $opsi['jasa_opsi_id'],
                    'nama' => $opsi['nama'],
                    'harga' => $opsi['harga'],
                ]);
            }

            foreach ($photos as $photo) {
                $path = $this->files->storeImage(
                    $photo,
                    'orders/'.$pesanan->public_id.'/referensi',
                    (int) config('kampusjasa.uploads.service_photo_max_kb', 5120),
                );

                PesananFoto::create(['pesanan_id' => $pesanan->id, 'path' => $path]);
            }

            $this->state->recordInitial($pesanan, $user, 'user', 'Pesanan dibuat.');

            if ($voucherResult['voucher'] !== null) {
                $this->vouchers->use($voucherResult['voucher'], $user, $pesanan, $voucherResult['diskon']);
            }

            Jasa::query()->whereKey($jasa->id)->increment('jumlah_dipesan');

            $threshold = (int) Settings::get('platform.suspicious_amount', 1000000);
            $recentOrders = Pesanan::query()
                ->where('user_id', $user->id)
                ->where('created_at', '>=', now()->subHour())
                ->count();

            if ($pesanan->total >= $threshold || $recentOrders >= 3) {
                $pesanan->forceFill([
                    'ditandai_mencurigakan' => true,
                    'alasan_mencurigakan' => $pesanan->total >= $threshold
                        ? 'Nilai pesanan melebihi ambang pemantauan.'
                        : 'Frekuensi pesanan tinggi dalam satu jam.',
                ])->save();
            }

            $this->audit->log('pesanan.buat', 'pesanan', $pesanan->id, null, ['total' => $pesanan->total], $user);

            return $pesanan;
        });
    }

    /**
     * @param  array{jadwal_mulai: string, catatan?: string|null}  $data
     */
    public function createFromOffer(User $user, Penawaran $penawaran, array $data): Pesanan
    {
        $permintaan = $penawaran->permintaan;

        if ($permintaan->user_id !== $user->id) {
            throw BusinessException::forbidden('Penawaran bukan milik permintaan Anda.');
        }

        if ($permintaan->status !== RequestStatus::Terbuka) {
            throw new BusinessException('Permintaan sudah ditutup atau kedaluwarsa.', 'REQUEST_CLOSED', 422);
        }

        if ($penawaran->status !== OfferStatus::Menunggu) {
            throw new BusinessException('Penawaran tidak lagi tersedia.', 'OFFER_UNAVAILABLE', 422);
        }

        $profile = $penawaran->penyedia->penyediaProfil;

        if ($profile === null || $profile->status_verifikasi !== VerificationStatus::Terverifikasi) {
            throw new BusinessException('Penyedia belum terverifikasi.', 'PROVIDER_NOT_VERIFIED', 422);
        }

        $scheduleAt = $this->parseSchedule((string) $data['jadwal_mulai']);

        if ($permintaan->titik_temu_id === null) {
            throw new BusinessException('Permintaan tidak memiliki titik temu.', 'MEETING_POINT_REQUIRED', 422);
        }

        $titik = $this->resolveMeetingPointById($permintaan->titik_temu_id);

        return DB::transaction(function () use ($user, $penawaran, $permintaan, $data, $scheduleAt, $titik): Pesanan {
            $pesanan = Pesanan::create([
                'kode' => $this->codes->generate(),
                'user_id' => $user->id,
                'penyedia_id' => $penawaran->penyedia_id,
                'penawaran_id' => $penawaran->id,
                'kategori_id' => $permintaan->kategori_id,
                'titik_temu_id' => $titik->id,
                'jadwal_mulai' => $scheduleAt,
                'catatan' => $data['catatan'] ?? $permintaan->deskripsi,
                'harga_jasa' => (int) $penawaran->harga,
                'biaya_tambahan' => 0,
                'biaya_layanan' => 0,
                'diskon' => 0,
                'total' => (int) $penawaran->harga,
                'status' => OrderStatus::MenungguKonfirmasi,
                'status_bayar' => PaymentStatus::Menunggu,
                'komisi_persen' => (float) Settings::get('platform.commission_percent', 7),
                'mdr_bearer' => (string) Settings::get('platform.mdr_bearer', 'platform'),
                'terms_version_id' => $this->terms->current()?->id,
                'kadaluarsa_konfirmasi_pada' => now()->addMinutes((int) config('kampusjasa.orders.provider_response_minutes', 15)),
            ]);

            $this->state->recordInitial($pesanan, $user, 'user', 'Pesanan dibuat dari penawaran.');

            $penawaran->forceFill(['status' => OfferStatus::Diterima])->save();

            Penawaran::query()
                ->where('permintaan_id', $permintaan->id)
                ->whereKeyNot($penawaran->id)
                ->where('status', OfferStatus::Menunggu->value)
                ->update(['status' => OfferStatus::Gugur->value]);

            $permintaan->forceFill(['status' => RequestStatus::Selesai])->save();

            return $pesanan;
        });
    }

    public function accept(Pesanan $pesanan, User $provider): Pesanan
    {
        $this->assertProvider($pesanan, $provider);

        if ($pesanan->status !== OrderStatus::MenungguKonfirmasi) {
            throw new BusinessException('Pesanan tidak dalam status menunggu konfirmasi.', 'INVALID_STATUS', 422);
        }

        if ($pesanan->kadaluarsa_konfirmasi_pada !== null && $pesanan->kadaluarsa_konfirmasi_pada->isPast()) {
            throw new BusinessException('Batas waktu konfirmasi telah lewat.', 'CONFIRMATION_EXPIRED', 422);
        }

        return $this->state->transition(
            $pesanan,
            OrderStatus::MenungguBayar,
            $provider,
            'penyedia',
            'Pesanan diterima penyedia.',
            [
                'diterima_pada' => now(),
                'kadaluarsa_bayar_pada' => now()->addMinutes((int) config('kampusjasa.orders.payment_window_minutes', 60)),
            ],
        );
    }

    public function reject(Pesanan $pesanan, User $provider, string $reason): Pesanan
    {
        $this->assertProvider($pesanan, $provider);

        return $this->cancel($pesanan, $provider, 'penyedia', $reason);
    }

    public function startWork(Pesanan $pesanan, User $provider): Pesanan
    {
        $this->assertProvider($pesanan, $provider);

        return $this->state->transition(
            $pesanan,
            OrderStatus::Dikerjakan,
            $provider,
            'penyedia',
            'Pekerjaan dimulai.',
            ['dikerjakan_pada' => now()],
        );
    }

    public function finishWork(Pesanan $pesanan, User $provider, UploadedFile $proof): Pesanan
    {
        $this->assertProvider($pesanan, $provider);

        $path = $this->files->storeImage(
            $proof,
            'orders/'.$pesanan->public_id.'/bukti',
            (int) config('kampusjasa.uploads.service_photo_max_kb', 5120),
        );

        PesananFoto::create(['pesanan_id' => $pesanan->id, 'path' => $path]);

        return $this->state->transition(
            $pesanan,
            OrderStatus::Selesai,
            $provider,
            'penyedia',
            'Pekerjaan ditandai selesai dengan bukti foto.',
            ['selesai_pada' => now()],
        );
    }

    public function confirm(Pesanan $pesanan, User $user): Pesanan
    {
        if ($pesanan->user_id !== $user->id) {
            throw BusinessException::forbidden('Pesanan bukan milik Anda.');
        }

        return DB::transaction(function () use ($pesanan, $user): Pesanan {
            $pesanan = $this->state->transition(
                $pesanan,
                OrderStatus::Ditutup,
                $user,
                'user',
                'Pesanan dikonfirmasi selesai oleh pembeli.',
                ['ditutup_pada' => now()],
            );

            if ($pesanan->escrow()->exists()) {
                $this->escrow->release($pesanan, $user);
            }

            PenyediaProfil::query()
                ->where('user_id', $pesanan->penyedia_id)
                ->increment('jumlah_selesai');

            return $pesanan;
        });
    }

    public function cancel(Pesanan $pesanan, ?User $actor, string $actorRole, string $reason): Pesanan
    {
        if (! in_array($pesanan->status, [
            OrderStatus::MenungguKonfirmasi,
            OrderStatus::MenungguBayar,
            OrderStatus::Diproses,
            OrderStatus::Dikerjakan,
            OrderStatus::Selesai,
        ], true)) {
            throw new BusinessException('Pesanan tidak dapat dibatalkan pada status ini.', 'INVALID_STATUS', 422);
        }

        $policy = match ($actorRole) {
            'penyedia' => $this->cancellation->forProviderCancel($pesanan),
            'sistem' => $this->cancellation->forSystemCancel($pesanan),
            default => $this->cancellation->forUserCancel($pesanan),
        };

        return DB::transaction(function () use ($pesanan, $actor, $actorRole, $reason, $policy): Pesanan {
            if (in_array($pesanan->status, [OrderStatus::MenungguKonfirmasi, OrderStatus::MenungguBayar], true)) {
                $this->vouchers->release($pesanan);
            }

            $pesanan = $this->state->transition(
                $pesanan,
                OrderStatus::Dibatalkan,
                $actor,
                $actorRole,
                $reason,
                [
                    'dibatalkan_pada' => now(),
                    'alasan_batal' => $reason,
                    'dibatalkan_oleh' => $actor?->id,
                    'refund_diminta' => $policy['refund'],
                    'kompensasi_penyedia' => $policy['kompensasi'],
                ],
            );

            if ($policy['refund'] > 0) {
                $jenis = $policy['refund'] >= $pesanan->total
                    ? RefundType::Penuh
                    : RefundType::Sebagian;

                $this->refunds->refundOrder(
                    $pesanan,
                    $jenis,
                    $policy['refund'],
                    $reason,
                    $policy['kompensasi'],
                    $actorRole === 'sistem' ? null : $actor,
                );
            }

            return $pesanan;
        });
    }

    private function assertCanOrder(User $user, Jasa $jasa): void
    {
        if ($jasa->penyedia_id === $user->id) {
            throw new BusinessException('Anda tidak dapat memesan jasa milik sendiri.', 'SELF_ORDER_FORBIDDEN', 403);
        }

        $profile = $jasa->penyedia->penyediaProfil;

        if ($jasa->status !== ServiceStatus::Aktif || $profile === null || $profile->status_verifikasi !== VerificationStatus::Terverifikasi) {
            throw new BusinessException('Jasa tidak tersedia untuk dipesan.', 'SERVICE_UNAVAILABLE', 422);
        }

        if ($profile->mode_libur) {
            throw new BusinessException('Penyedia sedang dalam mode libur.', 'PROVIDER_ON_BREAK', 422);
        }
    }

    private function assertNoOutstandingDebt(User $user): void
    {
        $max = (int) config('kampusjasa.platform.max_unpaid_orders_before_block', 2);

        $outstanding = Pesanan::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [OrderStatus::MenungguKonfirmasi->value, OrderStatus::MenungguBayar->value])
            ->count();

        if ($outstanding > $max) {
            throw new BusinessException(
                'Anda memiliki lebih dari dua pesanan yang belum dibayar. Selesaikan pembayaran terlebih dahulu.',
                'TOO_MANY_UNPAID_ORDERS',
                422,
            );
        }
    }

    private function parseSchedule(string $value): CarbonImmutable
    {
        $schedule = CarbonImmutable::parse($value)->setTimezone('UTC');

        if ($schedule->isPast()) {
            throw new BusinessException('Jadwal pesanan harus di masa depan.', 'SCHEDULE_IN_PAST', 422);
        }

        return $schedule;
    }

    private function resolveMeetingPoint(string $publicId): TitikTemu
    {
        $titik = TitikTemu::query()->where('public_id', $publicId)->where('aktif', true)->first();

        if ($titik === null) {
            throw new BusinessException('Titik temu tidak ditemukan atau tidak aktif.', 'MEETING_POINT_INVALID', 422);
        }

        return $titik;
    }

    private function resolveMeetingPointById(int $id): TitikTemu
    {
        $titik = TitikTemu::query()->whereKey($id)->where('aktif', true)->first();

        if ($titik === null) {
            throw new BusinessException('Titik temu tidak ditemukan atau tidak aktif.', 'MEETING_POINT_INVALID', 422);
        }

        return $titik;
    }

    private function assertServiceArea(Jasa $jasa, TitikTemu $titik): void
    {
        $area = JasaArea::query()
            ->where('jasa_id', $jasa->id)
            ->where(function ($query) use ($titik): void {
                $query->where('titik_temu_id', $titik->id)
                    ->orWhere(function ($inner) use ($titik): void {
                        $inner->whereNull('titik_temu_id')->where('zona_id', $titik->zona_id);
                    });
            })
            ->with('zona')
            ->first();

        if ($area === null) {
            throw new BusinessException('Titik temu tidak termasuk area layanan jasa ini.', 'OUTSIDE_SERVICE_AREA', 422);
        }

        if ($area->zona !== null && ! Geo::withinRadiusKm(
            (float) $titik->lat,
            (float) $titik->lng,
            (float) $area->zona->pusat_lat,
            (float) $area->zona->pusat_lng,
            (int) $area->zona->radius_m,
        )) {
            throw new BusinessException('Titik temu berada di luar zona layanan.', 'OUTSIDE_ZONE', 422);
        }
    }

    private function assertScheduleSlot(Jasa $jasa, CarbonImmutable $scheduleAt): void
    {
        $local = $scheduleAt->setTimezone((string) config('kampusjasa.display_timezone', 'Asia/Jakarta'));
        $day = (int) $local->format('N');
        $time = $local->format('H:i:s');

        $slot = JadwalJasa::query()
            ->where('jasa_id', $jasa->id)
            ->where('hari', $day)
            ->get()
            ->first(fn (JadwalJasa $item): bool => $time >= (string) $item->jam_mulai && $time <= (string) $item->jam_selesai);

        if ($slot === null) {
            throw new BusinessException('Jadwal yang dipilih di luar jam ketersediaan penyedia.', 'SCHEDULE_UNAVAILABLE', 422);
        }
    }

    private function assertQuotaAvailable(Jasa $jasa, CarbonImmutable $scheduleAt): void
    {
        $local = $scheduleAt->setTimezone((string) config('kampusjasa.display_timezone', 'Asia/Jakarta'));
        $day = (int) $local->format('N');

        $quota = (int) JadwalJasa::query()->where('jasa_id', $jasa->id)->where('hari', $day)->sum('kuota');

        $start = $local->startOfDay()->setTimezone('UTC');
        $end = $local->endOfDay()->setTimezone('UTC');

        $used = Pesanan::query()
            ->where('jasa_id', $jasa->id)
            ->whereBetween('jadwal_mulai', [$start, $end])
            ->where('status', '!=', OrderStatus::Dibatalkan->value)
            ->count();

        if ($used >= $quota) {
            throw new BusinessException('Kuota pesanan pada tanggal tersebut sudah penuh.', 'QUOTA_FULL', 422);
        }
    }

    private function assertProvider(Pesanan $pesanan, User $provider): void
    {
        if ($pesanan->penyedia_id !== $provider->id) {
            throw BusinessException::forbidden('Pesanan bukan milik Anda sebagai penyedia.');
        }
    }

    public function scheduleLabel(Pesanan $pesanan): string
    {
        return (string) Time::toApi($pesanan->jadwal_mulai);
    }
}
