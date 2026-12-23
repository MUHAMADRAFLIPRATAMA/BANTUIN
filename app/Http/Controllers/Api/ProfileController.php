<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\ChangePasswordRequest;
use App\Http\Requests\Profile\RequestEmailChangeRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Requests\Profile\VerifyEmailChangeRequest;
use App\Http\Resources\UserResource;
use App\Models\RefreshToken;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\FileStorageService;
use App\Services\OtpService;
use App\Services\PasswordResetService;
use App\Support\ApiResponse;
use App\Support\EmailDomain;
use App\Support\PhoneNumber;
use App\Support\UniqueViolation;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function __construct(
        private readonly OtpService $otp,
        private readonly FileStorageService $files,
        private readonly AuditLogger $audit,
        private readonly PasswordResetService $reset,
    ) {}

    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::success(
            (new UserResource($user->loadMissing('penyediaProfil')))->resolve(),
            'Profil pengguna.',
        );
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $recoveryUpdated = $request->exists('no_whatsapp');
        $normalizedRecovery = $recoveryUpdated
            ? PhoneNumber::normalize($request->input('no_whatsapp'))
            : null;
        $currentRecovery = PhoneNumber::normalize($user->no_whatsapp);
        $recoveryChanged = $recoveryUpdated && $normalizedRecovery !== $currentRecovery;

        if ($recoveryChanged) {
            $request->validate([
                'current_password' => ['nullable', 'string', 'max:255', 'required_without:confirmation_kode'],
                'confirmation_kode' => ['nullable', 'digits:6', 'required_without:current_password'],
            ]);

            $passwordError = $this->currentPasswordError($user, $request);

            if ($passwordError !== null) {
                return $passwordError;
            }
        }

        if ($recoveryUpdated && $normalizedRecovery !== null) {
            $phoneHash = PhoneNumber::hash($normalizedRecovery);
            $phoneBelongsToAnotherUser = $phoneHash !== null && User::query()
                ->where('no_whatsapp_hash', $phoneHash)
                ->where('id', '!=', $user->id)
                ->exists();

            if ($phoneBelongsToAnotherUser) {
                return $this->whatsappAlreadyUsedResponse();
            }
        }

        $before = $user->only(['nama', 'bio']);
        $profileData = $request->safe()->only(['nama', 'bio']);

        if ($recoveryUpdated) {
            $profileData['no_whatsapp'] = $normalizedRecovery;
        }

        try {
            DB::transaction(function () use ($user, $profileData, $recoveryChanged, $before): void {
                $user->fill($profileData)->save();

                if ($recoveryChanged) {
                    $this->revokeOtherSessions($user);
                }

                $this->audit->log('profil.ubah', 'users', $user->id, $before, $user->only(['nama', 'bio']), $user);
            });
        } catch (QueryException $exception) {
            if (UniqueViolation::is($exception)) {
                return $this->whatsappAlreadyUsedResponse();
            }

            throw $exception;
        }

        return ApiResponse::success(
            (new UserResource($user->fresh()->loadMissing('penyediaProfil')))->resolve(),
            'Profil berhasil diperbarui.',
        );
    }

    public function avatar(Request $request): JsonResponse
    {
        $request->validate([
            'foto' => ['required', 'file', 'max:'.(int) config('kampusjasa.uploads.avatar_max_kb', 2048)],
        ]);

        /** @var User $user */
        $user = $request->user();

        $old = $user->foto;
        $path = $this->files->storeSquareImage(
            $request->file('foto'),
            'avatars/'.$user->public_id,
            (int) config('kampusjasa.uploads.avatar_max_kb', 2048),
        );

        $user->forceFill(['foto' => $path])->save();
        $this->files->delete($old);

        $this->audit->log('profil.ubah_foto', 'users', $user->id, null, null, $user);

        return ApiResponse::success(['foto_url' => $this->files->signedUrl($path)], 'Foto profil diperbarui.');
    }

    public function requestConfirmationOtp(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->password_hash !== null) {
            return ApiResponse::error(
                'Akun ini harus dikonfirmasi dengan kata sandi.',
                422,
                'PASSWORD_AUTH_REQUIRED',
            );
        }

        $this->otp->issueAndSend($user, OtpPurpose::KonfirmasiProfil, $user->email, OtpChannel::Email);

        return ApiResponse::success(null, 'Kode konfirmasi profil telah dikirim ke email Anda.');
    }

    public function requestEmailChange(RequestEmailChangeRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $passwordError = $this->currentPasswordError($user, $request);

        if ($passwordError !== null) {
            return $passwordError;
        }

        $email = mb_strtolower((string) $request->string('email'));
        $message = 'Jika email tersedia, kode verifikasi telah dikirim ke email baru.';

        if (! $this->emailBelongsToAnotherUser($user, $email)) {
            $this->otp->issueAndSend($user, OtpPurpose::UbahEmail, $email, OtpChannel::Email);
        }

        return ApiResponse::success(null, $message);
    }

    public function verifyEmailChange(VerifyEmailChangeRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $email = mb_strtolower((string) $request->string('email'));

        $passwordError = $this->currentPasswordError($user, $request);

        if ($passwordError !== null) {
            return $passwordError;
        }

        if ($this->emailBelongsToAnotherUser($user, $email)) {
            return $this->otpInvalidResponse();
        }

        $this->otp->verify($user, OtpPurpose::UbahEmail, $email, (string) $request->string('kode'));

        $before = ['email' => $user->email];
        $domain = EmailDomain::campusDomain($email);

        try {
            DB::transaction(function () use ($user, $email, $domain): void {
                $this->reset->invalidateForUser($user);

                $user->forceFill([
                    'email' => $email,
                    'email_verified_at' => now(),
                    'email_kampus' => $domain !== null,
                    'email_kampus_domain' => $domain,
                ])->save();
            });
        } catch (QueryException $exception) {
            if (UniqueViolation::is($exception)) {
                return $this->otpInvalidResponse();
            }

            throw $exception;
        }

        $this->revokeOtherSessions($user);

        $this->audit->log('profil.ubah_email', 'users', $user->id, $before, ['email' => $email], $user);

        return ApiResponse::success(
            (new UserResource($user->fresh()->loadMissing('penyediaProfil')))->resolve(),
            'Email berhasil diperbarui.',
        );
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $passwordError = $this->currentPasswordError($user, $request);

        if ($passwordError !== null) {
            return $passwordError;
        }

        $password = (string) $request->string('password');

        DB::transaction(function () use ($user, $password): void {
            $user->forceFill(['password_hash' => $password])->save();
            $this->reset->invalidateForUser($user);
            $this->revokeOtherSessions($user);

            $this->audit->log('profil.ubah_sandi', 'users', $user->id, null, null, $user);
        });

        return ApiResponse::success(null, 'Kata sandi berhasil diperbarui. Perangkat lain telah dikeluarkan.');
    }

    private function currentPasswordError(User $user, Request $request): ?JsonResponse
    {
        if ($user->password_hash === null) {
            $code = (string) $request->string('confirmation_kode');

            if ($code === '') {
                return ApiResponse::error('Kode konfirmasi profil wajib diisi.', 422, 'OTP_REQUIRED', [
                    'confirmation_kode' => ['Kode konfirmasi profil wajib diisi.'],
                ]);
            }

            $this->otp->verify($user, OtpPurpose::KonfirmasiProfil, $user->email, $code);

            return null;
        }

        $password = (string) $request->string('current_password');

        if ($password === '' || ! Hash::check($password, $user->password_hash)) {
            return ApiResponse::error('Kata sandi lama tidak sesuai.', 422, 'INVALID_CURRENT_PASSWORD', [
                'current_password' => ['Kata sandi lama tidak sesuai.'],
            ]);
        }

        return null;
    }

    private function whatsappAlreadyUsedResponse(): JsonResponse
    {
        return ApiResponse::error('Nomor WhatsApp sudah digunakan oleh akun lain.', 422, 'WHATSAPP_ALREADY_USED', [
            'no_whatsapp' => ['Nomor WhatsApp sudah digunakan oleh akun lain.'],
        ]);
    }

    private function emailBelongsToAnotherUser(User $user, string $email): bool
    {
        return User::query()
            ->where('email', $email)
            ->where('id', '!=', $user->id)
            ->exists();
    }

    private function otpInvalidResponse(): JsonResponse
    {
        return ApiResponse::error('Kode verifikasi tidak valid atau sudah digunakan.', 422, 'OTP_INVALID');
    }

    private function revokeOtherSessions(User $user): void
    {
        $currentTokenId = $user->currentTokenId();
        $currentFamilyId = null;

        if ($currentTokenId !== null) {
            $currentFamilyId = RefreshToken::query()
                ->where('user_id', $user->id)
                ->where('access_token_id', $currentTokenId)
                ->value('family_id');

            $user->tokens()->where('id', '!=', $currentTokenId)->delete();
        }

        $refreshTokens = RefreshToken::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at');

        if ($currentFamilyId !== null) {
            $refreshTokens->where('family_id', '!=', $currentFamilyId);
        }

        $refreshTokens->update(['revoked_at' => now()]);
    }
}
