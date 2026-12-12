<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Enums\Role;
use App\Enums\TermsContext;
use App\Exceptions\BusinessException;
use App\Models\PenyediaProfil;
use App\Models\RefreshToken;
use App\Models\TermsVersion;
use App\Models\User;
use App\Support\EmailDomain;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Registrasi, verifikasi OTP, login, dan peralihan peran (Modul A).
 */
final class AuthService
{
    public function __construct(
        private readonly OtpService $otp,
        private readonly TokenService $tokens,
        private readonly TermsService $terms,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{nama: string, email: string, no_whatsapp: string, password: string, terms_version_id: string, setuju: bool}  $data
     * @return array{user: User|null, registered: bool}
     */
    public function register(array $data): array
    {
        $email = mb_strtolower(trim($data['email']));

        $existing = User::query()->where('email', $email)->first();

        if ($existing !== null) {
            // Hindari enumerasi akun: respons sama dengan pendaftaran baru.
            return ['user' => null, 'registered' => false];
        }

        $version = $this->resolveTermsVersion($data['terms_version_id']);

        try {
            $user = DB::transaction(function () use ($data, $email, $version): User {
                $user = User::create([
                    'nama' => trim($data['nama']),
                    'email' => $email,
                    'no_whatsapp' => $data['no_whatsapp'],
                    'password_hash' => $data['password'],
                ]);

                $domain = EmailDomain::campusDomain($email);

                $user->forceFill([
                    'email_kampus' => $domain !== null,
                    'email_kampus_domain' => $domain,
                ])->save();

                $this->terms->accept($user, $version, TermsContext::Registrasi);

                $this->audit->log(
                    aksi: 'akun.registrasi',
                    entitas: 'users',
                    entitasId: $user->id,
                    after: ['email' => $email],
                    actor: $user,
                );

                return $user;
            });
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? null) === '23505') {
                return ['user' => null, 'registered' => false];
            }

            throw $exception;
        }

        $this->otp->issueAndSend($user, OtpPurpose::Registrasi, $email, OtpChannel::Email);

        return ['user' => $user, 'registered' => true];
    }

    /**
     * @return array{user: User, access_token: string, access_expires_at: Carbon, refresh_token: string}
     */
    public function verifyRegistration(string $email, string $kode, string $deviceName): array
    {
        $email = mb_strtolower(trim($email));
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            throw new BusinessException('Kode verifikasi tidak valid.', 'OTP_INVALID', 422);
        }

        if ($user->email_verified_at !== null) {
            throw new BusinessException('Email sudah terverifikasi. Silakan masuk.', 'EMAIL_ALREADY_VERIFIED', 422);
        }

        $this->otp->verify($user, OtpPurpose::Registrasi, $email, $kode);

        $user->forceFill(['email_verified_at' => now()])->save();

        $this->audit->log('akun.email_terverifikasi', 'users', $user->id, null, ['email_verified_at' => now()], $user);

        return $this->issueSession($user, $deviceName);
    }

    public function resendRegistrationOtp(string $email): void
    {
        $user = User::query()->where('email', mb_strtolower(trim($email)))->first();

        if ($user === null || $user->email_verified_at !== null) {
            return;
        }

        $this->otp->issueAndSend($user, OtpPurpose::Registrasi, $user->email, OtpChannel::Email);
    }

    /**
     * @return array{user: User, access_token: string, access_expires_at: Carbon, refresh_token: string}
     */
    public function login(string $email, string $password, string $deviceName): array
    {
        $user = User::query()->where('email', mb_strtolower(trim($email)))->first();

        if ($user === null || ! Hash::check($password, $user->password_hash)) {
            throw new BusinessException('Email atau kata sandi salah.', 'INVALID_CREDENTIALS', 401);
        }

        if ($user->email_verified_at === null) {
            throw new BusinessException(
                'Email belum diverifikasi. Periksa kode verifikasi yang dikirim.',
                'EMAIL_NOT_VERIFIED',
                403,
            );
        }

        if (! $user->status->canTransact()) {
            throw new BusinessException(
                'Akun Anda sedang dibatasi. Hubungi admin untuk informasi lebih lanjut.',
                'ACCOUNT_RESTRICTED',
                403,
            );
        }

        $user->forceFill(['terakhir_aktif_pada' => now()])->save();

        $this->audit->log('akun.login', 'users', $user->id, null, ['ip' => request()->ip()], $user);

        return $this->issueSession($user, $deviceName);
    }

    public function logout(User $user, ?string $plainRefreshToken = null): void
    {
        $this->tokens->revokeCurrentAccessToken($user);

        if (is_string($plainRefreshToken) && $plainRefreshToken !== '') {
            $model = RefreshToken::query()
                ->where('token_hash', hash('sha256', $plainRefreshToken))
                ->where('user_id', $user->id)
                ->first();

            if ($model !== null) {
                $this->tokens->revokeFamily($model->family_id);
            }
        }

        $this->audit->log('akun.logout', 'users', $user->id, null, null, $user);
    }

    public function logoutAll(User $user): void
    {
        $this->tokens->revokeAllForUser($user);
        $this->audit->log('akun.logout_semua_perangkat', 'users', $user->id, null, null, $user);
    }

    public function switchRole(User $user, Role $role): User
    {
        if ($role === Role::Admin) {
            throw new BusinessException('Peran admin tidak dapat diaktifkan sendiri.', 'ROLE_FORBIDDEN', 403);
        }

        if ($role === Role::Jasa && ! $user->punya_peran_penyedia) {
            $user->forceFill([
                'punya_peran_penyedia' => true,
                'role_aktif' => Role::Jasa,
            ])->save();

            PenyediaProfil::query()->firstOrCreate(
                ['user_id' => $user->id],
                ['nama_tampilan' => $user->nama],
            );

            $this->audit->log('akun.aktifkan_peran_penyedia', 'users', $user->id, ['role_aktif' => 'user'], ['role_aktif' => 'jasa'], $user);

            return $user;
        }

        $before = $user->role_aktif;

        $user->forceFill(['role_aktif' => $role])->save();

        $this->audit->log('akun.ganti_peran', 'users', $user->id, ['role_aktif' => $before->value], ['role_aktif' => $role->value], $user);

        return $user;
    }

    /**
     * @return array{user: User, access_token: string, access_expires_at: Carbon, refresh_token: string}
     */
    private function issueSession(User $user, string $deviceName): array
    {
        $access = $this->tokens->issueAccessToken($user, $deviceName);
        $refresh = $this->tokens->issueRefreshToken($user);

        return [
            'user' => $user,
            'access_token' => $access['token'],
            'access_expires_at' => $access['expires_at'],
            'refresh_token' => $refresh['plain'],
        ];
    }

    private function resolveTermsVersion(string $publicId): TermsVersion
    {
        $version = TermsVersion::query()->where('public_id', $publicId)->first();

        if ($version === null || $version->berlaku_dari->isFuture()) {
            throw new BusinessException(
                'Anda harus menyetujui Syarat dan Ketentuan versi terbaru.',
                'TERMS_NOT_ACCEPTED',
                422,
            );
        }

        return $version;
    }
}
