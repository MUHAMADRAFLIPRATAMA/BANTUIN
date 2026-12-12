<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Exceptions\BusinessException;
use App\Mail\OtpMail;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

/**
 * OTP enam digit: berlaku 5 menit (reset sandi 30 menit), sekali pakai,
 * disimpan ter-hash, dibatasi percobaan (FR-A01, FR-A04, FR-A10).
 */
final class OtpService
{
    public function issue(
        ?User $user,
        OtpPurpose $jenis,
        string $identifier,
        OtpChannel $tujuan = OtpChannel::Email,
    ): string {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $hash = $this->hashIdentifier($identifier);

        DB::transaction(function () use ($user, $jenis, $hash, $tujuan, $code): void {
            OtpCode::query()
                ->where('user_id', $user?->id)
                ->where('jenis', $jenis->value)
                ->whereNull('dipakai_pada')
                ->update(['dipakai_pada' => now()]);

            OtpCode::create([
                'user_id' => $user?->id,
                'tujuan' => $tujuan->value,
                'identifier_hash' => $hash,
                'jenis' => $jenis,
                'kode_hash' => Hash::make($code),
                'percobaan' => 0,
                'maks_percobaan' => (int) config('kampusjasa.auth.otp_max_attempts', 5),
                'kedaluwarsa_pada' => now()->addMinutes($jenis->ttlMinutes()),
                'ip' => request()->ip(),
            ]);
        });

        return $code;
    }

    public function issueAndSend(
        ?User $user,
        OtpPurpose $jenis,
        string $identifier,
        OtpChannel $tujuan = OtpChannel::Email,
    ): void {
        $code = $this->issue($user, $jenis, $identifier, $tujuan);

        if ($tujuan === OtpChannel::Email) {
            Mail::to($identifier)->send(new OtpMail($code, $jenis));

            return;
        }

        // Kanal WhatsApp memakai adapter pada Modul H; bila belum aktif, kode
        // dicatat pada log agar pengembang dapat menguji alur.
        logger()->info('OTP WhatsApp (adapter belum aktif)', [
            'identifier' => $this->maskIdentifier($identifier),
            'jenis' => $jenis->value,
        ]);
    }

    /**
     * @throws BusinessException
     */
    public function verify(?User $user, OtpPurpose $jenis, string $identifier, string $code): OtpCode
    {
        $hash = $this->hashIdentifier($identifier);

        return DB::transaction(function () use ($user, $jenis, $hash, $code): OtpCode {
            $otp = OtpCode::query()
                ->where('identifier_hash', $hash)
                ->where('jenis', $jenis->value)
                ->whereNull('dipakai_pada')
                ->when($user !== null, fn ($q) => $q->where('user_id', $user->id))
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($otp === null) {
                throw new BusinessException(
                    'Kode verifikasi tidak valid atau sudah digunakan.',
                    'OTP_INVALID',
                    422,
                );
            }

            if ($otp->isExpired()) {
                throw new BusinessException('Kode verifikasi sudah kedaluwarsa.', 'OTP_EXPIRED', 422);
            }

            if ($otp->isExhausted()) {
                throw new BusinessException(
                    'Terlalu banyak percobaan. Minta kode baru.',
                    'OTP_EXHAUSTED',
                    429,
                );
            }

            if (! Hash::check($code, $otp->kode_hash)) {
                $otp->percobaan = $otp->percobaan + 1;

                if ($otp->isExhausted()) {
                    $otp->dipakai_pada = now();
                }

                $otp->save();

                throw new BusinessException(
                    'Kode verifikasi tidak valid atau sudah digunakan.',
                    'OTP_INVALID',
                    422,
                );
            }

            $otp->dipakai_pada = now();
            $otp->save();

            return $otp;
        });
    }

    public function hashIdentifier(string $identifier): string
    {
        return hash('sha256', $this->normalizeIdentifier($identifier));
    }

    public function normalizeIdentifier(string $identifier): string
    {
        $identifier = trim($identifier);

        if (str_contains($identifier, '@')) {
            return mb_strtolower($identifier);
        }

        $digits = preg_replace('/\D+/', '', $identifier) ?? '';

        if (str_starts_with($digits, '62')) {
            $digits = '0'.substr($digits, 2);
        }

        return $digits;
    }

    private function maskIdentifier(string $identifier): string
    {
        if (str_contains($identifier, '@')) {
            [$local, $domain] = explode('@', $identifier, 2);

            return substr($local, 0, 2).'***@'.$domain;
        }

        return substr($identifier, 0, 4).'****'.substr($identifier, -2);
    }
}
