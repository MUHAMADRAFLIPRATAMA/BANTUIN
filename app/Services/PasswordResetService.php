<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Exceptions\BusinessException;
use App\Mail\PasswordResetMail;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Pemulihan kata sandi: tautan email 30 menit sekali pakai, atau OTP
 * (email/WhatsApp) dengan masa berlaku 30 menit (FR-A04).
 */
final class PasswordResetService
{
    public function __construct(
        private readonly OtpService $otp,
        private readonly TokenService $tokens,
        private readonly AuditLogger $audit,
    ) {}

    public function invalidateForUser(User $user): void
    {
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        OtpCode::query()
            ->where('user_id', $user->id)
            ->where('jenis', OtpPurpose::ResetSandi->value)
            ->whereNull('dipakai_pada')
            ->update(['dipakai_pada' => now()]);
    }

    public function sendLink(string $email): void
    {
        $email = mb_strtolower(trim($email));
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            // Anti-enumerasi: respons identik untuk email terdaftar/tidak.
            return;
        }

        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            ['token' => hash('sha256', $token), 'created_at' => now()],
        );

        Mail::to($email)->send(new PasswordResetMail($token, $email));
    }

    public function reset(string $email, string $token, string $password): void
    {
        $email = mb_strtolower(trim($email));

        DB::transaction(function () use ($email, $token, $password): void {
            $row = DB::table('password_reset_tokens')
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if ($row === null || ! hash_equals((string) $row->token, hash('sha256', $token))) {
                throw new BusinessException('Tautan reset tidak valid atau sudah digunakan.', 'RESET_TOKEN_INVALID', 422);
            }

            $createdAt = Carbon::parse((string) $row->created_at);
            $ttl = (int) config('kampusjasa.auth.password_reset_ttl_minutes', 30);

            if ($createdAt->addMinutes($ttl)->isPast()) {
                throw new BusinessException('Tautan reset sudah kedaluwarsa. Minta tautan baru.', 'RESET_TOKEN_EXPIRED', 422);
            }

            $user = User::query()->where('email', $email)->lockForUpdate()->first();

            if ($user === null) {
                throw new BusinessException('Tautan reset tidak valid atau sudah digunakan.', 'RESET_TOKEN_INVALID', 422);
            }

            $user->forceFill(['password_hash' => $password])->save();

            $this->invalidateForUser($user);

            $this->tokens->revokeAllForUser($user);

            $this->audit->log('akun.reset_sandi', 'users', $user->id, null, null, $user);
        });
    }

    public function sendOtp(string $identifier): void
    {
        $channel = str_contains($identifier, '@') ? OtpChannel::Email : OtpChannel::WhatsApp;
        $this->otp->assertChannelAvailable($channel);

        $user = User::findByIdentifier($identifier);

        if ($user === null) {
            return;
        }

        $this->otp->issueAndSend($user, OtpPurpose::ResetSandi, $identifier, $channel);
    }

    public function resetWithOtp(string $identifier, string $kode, string $password): void
    {
        $user = User::findByIdentifier($identifier);

        if ($user === null) {
            throw new BusinessException(
                'Kode verifikasi tidak valid atau sudah digunakan.',
                'OTP_INVALID',
                422,
            );
        }

        $this->otp->verify(
            $user,
            OtpPurpose::ResetSandi,
            $identifier,
            $kode,
            function () use ($user, $password): void {
                $user->forceFill(['password_hash' => $password])->save();

                $this->invalidateForUser($user);
                $this->tokens->revokeAllForUser($user);

                $this->audit->log('akun.reset_sandi', 'users', $user->id, null, null, $user);
            },
        );
    }
}
