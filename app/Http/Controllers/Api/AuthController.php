<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RefreshTokenRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResendOtpRequest;
use App\Http\Requests\Auth\SwitchRoleRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuthService;
use App\Services\TokenService;
use App\Support\ApiResponse;
use App\Support\Time;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly TokenService $tokens,
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $this->auth->register([
            'nama' => (string) $request->string('nama'),
            'email' => (string) $request->string('email'),
            'no_whatsapp' => (string) $request->string('no_whatsapp'),
            'password' => (string) $request->string('password'),
            'terms_version_id' => (string) $request->string('terms_version_id'),
            'setuju' => true,
        ]);

        return ApiResponse::success(
            null,
            'Pendaftaran diterima. Jika email belum terdaftar, kode verifikasi telah dikirim.',
            201,
        );
    }

    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $session = $this->auth->verifyRegistration(
            (string) $request->string('email'),
            (string) $request->string('kode'),
            $this->deviceName($request),
        );

        return ApiResponse::success($this->sessionPayload($session), 'Email berhasil diverifikasi.');
    }

    public function resendOtp(ResendOtpRequest $request): JsonResponse
    {
        $this->auth->resendRegistrationOtp((string) $request->string('email'));

        return ApiResponse::success(null, 'Jika email terdaftar dan belum terverifikasi, kode baru telah dikirim.');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $session = $this->auth->login(
            (string) $request->string('email'),
            (string) $request->string('password'),
            $this->deviceName($request),
        );

        return ApiResponse::success($this->sessionPayload($session), 'Berhasil masuk.');
    }

    public function refresh(RefreshTokenRequest $request): JsonResponse
    {
        $session = $this->tokens->rotateRefreshToken(
            (string) $request->string('refresh_token'),
            $this->deviceName($request),
        );

        return ApiResponse::success([
            'user' => (new UserResource($session['user']->loadMissing('penyediaProfil')))->resolve(),
            'token' => [
                'access_token' => $session['access_token'],
                'token_type' => 'Bearer',
                'expires_at' => Time::toApi($session['access_expires_at']),
                'refresh_token' => $session['refresh_token'],
                'refresh_expires_at' => Time::toApi(now()->addDays((int) config('kampusjasa.auth.refresh_token_ttl_days', 30))),
            ],
        ], 'Sesi diperbarui.');
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->auth->logout($user, $request->input('refresh_token'));

        return ApiResponse::success(null, 'Berhasil keluar.');
    }

    public function logoutAll(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->auth->logoutAll($user);

        return ApiResponse::success(null, 'Seluruh perangkat telah dikeluarkan.');
    }

    public function switchRole(SwitchRoleRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $role = Role::from((string) $request->string('role'));
        $user = $this->auth->switchRole($user, $role);

        return ApiResponse::success(
            (new UserResource($user->loadMissing('penyediaProfil')))->resolve(),
            'Peran aktif diperbarui menjadi '.$role->label().'.',
        );
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::success(
            (new UserResource($user->loadMissing('penyediaProfil')))->resolve(),
            'Profil pengguna.',
        );
    }

    /**
     * @param  array{user: User, access_token: string, access_expires_at: Carbon, refresh_token: string}  $session
     * @return array<string, mixed>
     */
    private function sessionPayload(array $session): array
    {
        return [
            'user' => (new UserResource($session['user']->loadMissing('penyediaProfil')))->resolve(),
            'token' => [
                'access_token' => $session['access_token'],
                'token_type' => 'Bearer',
                'expires_at' => Time::toApi($session['access_expires_at']),
                'refresh_token' => $session['refresh_token'],
                'refresh_expires_at' => Time::toApi(now()->addDays((int) config('kampusjasa.auth.refresh_token_ttl_days', 30))),
            ],
        ];
    }

    private function deviceName(Request $request): string
    {
        $name = $request->input('device_name');

        if (is_string($name) && trim($name) !== '') {
            return substr(trim($name), 0, 100);
        }

        $agent = (string) $request->userAgent();

        return $agent !== '' ? substr($agent, 0, 100) : 'api';
    }
}
