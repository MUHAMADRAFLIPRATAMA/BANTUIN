<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\DeleteAccountRequest;
use App\Models\User;
use App\Services\AccountAnonymizer;
use App\Services\OtpService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    public function __construct(
        private readonly AccountAnonymizer $anonymizer,
        private readonly OtpService $otp,
    ) {}

    public function sendOtp(Request $request): JsonResponse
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

        $this->otp->issueAndSend($user, OtpPurpose::HapusAkun, $user->email, OtpChannel::Email);

        return ApiResponse::success(null, 'Kode verifikasi hapus akun telah dikirim ke email Anda.');
    }

    public function destroy(DeleteAccountRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->password_hash !== null) {
            if (! Hash::check((string) $request->string('password'), $user->password_hash)) {
                return ApiResponse::error('Kata sandi tidak sesuai.', 422, 'INVALID_PASSWORD', [
                    'password' => ['Kata sandi tidak sesuai.'],
                ]);
            }

            $this->anonymizer->anonymize($user);

            return ApiResponse::success(null, 'Akun telah dinonaktifkan dan data pribadi dianonimkan.');
        }

        $code = (string) $request->string('kode');

        if ($code === '') {
            return ApiResponse::error('Kode verifikasi hapus akun wajib diisi.', 422, 'OTP_REQUIRED', [
                'kode' => ['Kode verifikasi hapus akun wajib diisi.'],
            ]);
        }

        $this->otp->verify(
            $user,
            OtpPurpose::HapusAkun,
            $user->email,
            $code,
            function () use ($user): void {
                $this->anonymizer->anonymize($user);
            },
        );

        return ApiResponse::success(null, 'Akun telah dinonaktifkan dan data pribadi dianonimkan.');
    }
}
