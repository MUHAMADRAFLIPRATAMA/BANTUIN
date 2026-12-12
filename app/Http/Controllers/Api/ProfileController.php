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
use App\Support\ApiResponse;
use App\Support\EmailDomain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function __construct(
        private readonly OtpService $otp,
        private readonly FileStorageService $files,
        private readonly AuditLogger $audit,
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
        $before = $user->only(['nama', 'bio']);

        $user->fill($request->safe()->only(['nama', 'bio', 'no_whatsapp']))->save();

        $this->audit->log('profil.ubah', 'users', $user->id, $before, $user->only(['nama', 'bio']), $user);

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

    public function requestEmailChange(RequestEmailChangeRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $email = mb_strtolower((string) $request->string('email'));

        $this->otp->issueAndSend($user, OtpPurpose::UbahEmail, $email, OtpChannel::Email);

        return ApiResponse::success(null, 'Kode verifikasi telah dikirim ke email baru.');
    }

    public function verifyEmailChange(VerifyEmailChangeRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $email = mb_strtolower((string) $request->string('email'));

        $this->otp->verify($user, OtpPurpose::UbahEmail, $email, (string) $request->string('kode'));

        $before = ['email' => $user->email];

        $domain = EmailDomain::campusDomain($email);

        $user->forceFill([
            'email' => $email,
            'email_verified_at' => now(),
            'email_kampus' => $domain !== null,
            'email_kampus_domain' => $domain,
        ])->save();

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

        if (! Hash::check((string) $request->string('current_password'), $user->password_hash)) {
            return ApiResponse::error('Kata sandi lama tidak sesuai.', 422, 'INVALID_CURRENT_PASSWORD', [
                'current_password' => ['Kata sandi lama tidak sesuai.'],
            ]);
        }

        $user->forceFill(['password_hash' => (string) $request->string('password')])->save();

        $currentTokenId = $user->currentTokenId();

        if ($currentTokenId !== null) {
            $user->tokens()->where('id', '!=', $currentTokenId)->delete();
        }

        RefreshToken::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $this->audit->log('profil.ubah_sandi', 'users', $user->id, null, null, $user);

        return ApiResponse::success(null, 'Kata sandi berhasil diperbarui. Perangkat lain telah dikeluarkan.');
    }
}
