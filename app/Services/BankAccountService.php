<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Enums\StatusCocok;
use App\Exceptions\BusinessException;
use App\Models\RekeningPenyedia;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Rekening pencairan: verifikasi ulang OTP + konfirmasi admin, pencocokan
 * nama pemilik rekening dengan identitas penyedia (FR-A10, FR-B09, FR-G18).
 */
final class BankAccountService
{
    public function __construct(
        private readonly OtpService $otp,
        private readonly IdentityMatcher $matcher,
        private readonly AuditLogger $audit,
    ) {}

    public function sendOtp(User $user, string $channel): void
    {
        $identifier = $this->identifier($user, $channel);

        $this->otp->issueAndSend(
            $user,
            OtpPurpose::UbahRekening,
            $identifier,
            $channel === 'whatsapp' ? OtpChannel::WhatsApp : OtpChannel::Email,
        );
    }

    /**
     * @param  array{bank: string, nomor: string, nama_pemilik: string, otp: string, kanal: string}  $data
     */
    public function store(User $user, array $data): RekeningPenyedia
    {
        $identifier = $this->identifier($user, $data['kanal']);

        $this->otp->verify($user, OtpPurpose::UbahRekening, $identifier, $data['otp']);

        return DB::transaction(function () use ($user, $data): RekeningPenyedia {
            RekeningPenyedia::query()
                ->where('penyedia_id', $user->id)
                ->where('aktif', true)
                ->update(['aktif' => false]);

            $matches = $this->matcher->namesMatch($user->nama, $data['nama_pemilik']);

            $rekening = RekeningPenyedia::create([
                'penyedia_id' => $user->id,
                'bank' => trim($data['bank']),
                'nomor' => $data['nomor'],
                'nama_pemilik' => trim($data['nama_pemilik']),
                'status_cocok' => $matches ? StatusCocok::Cocok : StatusCocok::TidakCocok,
                'aktif' => true,
            ]);

            $this->audit->log(
                'rekening.ajukan',
                'rekening_penyedia',
                $rekening->id,
                null,
                [
                    'bank' => $rekening->bank,
                    'nama_pemilik' => $rekening->nama_pemilik,
                    'status_cocok' => $rekening->status_cocok->value,
                ],
                $user,
            );

            return $rekening;
        });
    }

    public function verify(
        RekeningPenyedia $rekening,
        User $admin,
        bool $setuju,
        ?string $catatan,
        bool $paksaCocok = false,
    ): RekeningPenyedia {
        if ($paksaCocok && ($catatan === null || trim($catatan) === '')) {
            throw new BusinessException(
                'Persetujuan manual wajib disertai catatan alasan.',
                'ADMIN_NOTE_REQUIRED',
                422,
            );
        }

        return DB::transaction(function () use ($rekening, $admin, $setuju, $catatan, $paksaCocok): RekeningPenyedia {
            $before = $rekening->status_cocok->value;

            if (! $setuju) {
                $rekening->forceFill([
                    'status_cocok' => StatusCocok::TidakCocok,
                    'dikonfirmasi_admin' => false,
                    'diverifikasi_oleh' => $admin->id,
                    'catatan_admin' => $catatan,
                ])->save();

                $this->audit->log('rekening.tolak', 'rekening_penyedia', $rekening->id, ['status_cocok' => $before], ['status_cocok' => 'tidak_cocok'], $admin);

                return $rekening;
            }

            $matches = $this->matcher->namesMatch($rekening->penyedia->nama, $rekening->nama_pemilik);

            if (! $matches && ! $paksaCocok) {
                throw new BusinessException(
                    'Nama pemilik rekening tidak cocok dengan identitas penyedia. Gunakan persetujuan manual bercatatan bila berbeda karena alasan sah.',
                    'BANK_NAME_MISMATCH',
                    422,
                );
            }

            $rekening->forceFill([
                'status_cocok' => $paksaCocok ? StatusCocok::DisetujuiManual : StatusCocok::Cocok,
                'dikonfirmasi_admin' => true,
                'dikonfirmasi_pada' => now(),
                'diverifikasi_oleh' => $admin->id,
                'catatan_admin' => $catatan,
            ])->save();

            $this->audit->log(
                'rekening.setujui',
                'rekening_penyedia',
                $rekening->id,
                ['status_cocok' => $before],
                ['status_cocok' => $rekening->status_cocok->value, 'dikonfirmasi_admin' => true],
                $admin,
            );

            return $rekening;
        });
    }

    public function activeAccount(User $user): ?RekeningPenyedia
    {
        return RekeningPenyedia::query()
            ->where('penyedia_id', $user->id)
            ->where('aktif', true)
            ->orderByDesc('id')
            ->first();
    }

    private function identifier(User $user, string $channel): string
    {
        if ($channel === 'whatsapp') {
            if (blank($user->no_whatsapp)) {
                throw new BusinessException(
                    'Nomor WhatsApp belum diisi pada profil.',
                    'WHATSAPP_MISSING',
                    422,
                );
            }

            return (string) $user->no_whatsapp;
        }

        return $user->email;
    }
}
