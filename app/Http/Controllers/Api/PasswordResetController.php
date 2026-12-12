<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordOtpRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\SendResetOtpRequest;
use App\Services\PasswordResetService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class PasswordResetController extends Controller
{
    public function __construct(private readonly PasswordResetService $reset) {}

    public function forgot(ForgotPasswordRequest $request): JsonResponse
    {
        $this->reset->sendLink((string) $request->string('email'));

        return ApiResponse::success(
            null,
            'Jika email terdaftar, tautan reset kata sandi telah dikirim.',
        );
    }

    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $this->reset->reset(
            (string) $request->string('email'),
            (string) $request->string('token'),
            (string) $request->string('password'),
        );

        return ApiResponse::success(null, 'Kata sandi berhasil diperbarui. Silakan masuk kembali.');
    }

    public function sendOtp(SendResetOtpRequest $request): JsonResponse
    {
        $this->reset->sendOtp((string) $request->string('identifier'));

        return ApiResponse::success(
            null,
            'Jika data terdaftar, kode verifikasi telah dikirim.',
        );
    }

    public function resetWithOtp(ResetPasswordOtpRequest $request): JsonResponse
    {
        $this->reset->resetWithOtp(
            (string) $request->string('identifier'),
            (string) $request->string('kode'),
            (string) $request->string('password'),
        );

        return ApiResponse::success(null, 'Kata sandi berhasil diperbarui. Silakan masuk kembali.');
    }
}
