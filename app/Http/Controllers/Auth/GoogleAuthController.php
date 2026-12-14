<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TokenService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Throwable;

class GoogleAuthController extends Controller
{
    public function __construct(private readonly TokenService $tokens) {}

    public function redirect(): RedirectResponse
    {
        /** @var AbstractProvider $provider */
        $provider = Socialite::driver('google');

        return $provider->stateless()->redirect();
    }

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'state' => ['required', 'string', 'size:64'],
            'role' => ['required', 'in:penyedia,pencari'],
        ]);

        $google = Cache::pull('google-registration:'.$validated['state']);

        if (! is_array($google)) {
            return ApiResponse::error('Sesi registrasi Google sudah kedaluwarsa.', 422, 'GOOGLE_REGISTRATION_EXPIRED');
        }

        $role = $validated['role'] === 'penyedia' ? Role::Jasa : Role::User;
        $user = User::query()->where('google_id', $google['google_id'])->first()
            ?? User::query()->where('email', $google['email'])->first();

        $isNewUser = $user === null;

        if ($isNewUser) {
            $user = User::create([
                'nama' => $google['nama'],
                'email' => $google['email'],
                'google_id' => $google['google_id'],
                'avatar' => $google['avatar'],
            ]);
        }

        $user->forceFill([
            'google_id' => $google['google_id'],
            'avatar' => $google['avatar'],
            'role_aktif' => $isNewUser ? $role : $user->role_aktif,
            'email_verified_at' => $user->email_verified_at ?? now(),
            'terakhir_aktif_pada' => now(),
        ])->save();

        return ApiResponse::success([
            'token' => $this->tokens->issueAccessToken($user, 'google-web')['token'],
            'role' => $user->role_aktif->value,
        ], 'Registrasi Google berhasil.');
    }

    public function callback(): RedirectResponse
    {
        try {
            /** @var AbstractProvider $provider */
            $provider = Socialite::driver('google');
            $googleUser = $provider->stateless()->user();
            $email = mb_strtolower(trim((string) $googleUser->getEmail()));

            if ($email === '' || $googleUser->getId() === null) {
                throw new \RuntimeException('Data akun Google tidak lengkap.');
            }

            $user = User::query()->where('google_id', (string) $googleUser->getId())->first()
                ?? User::query()->where('email', $email)->first();

            if ($user === null) {
                $state = Str::random(64);
                Cache::put('google-registration:'.$state, [
                    'google_id' => (string) $googleUser->getId(),
                    'nama' => trim((string) ($googleUser->getName() ?: $email)),
                    'email' => $email,
                    'avatar' => $googleUser->getAvatar(),
                ], now()->addMinutes(10));

                return redirect()->away(
                    rtrim((string) config('kampusjasa.frontend_url'), '/').'/register/google?state='.urlencode($state),
                );
            }

            $user->forceFill([
                'google_id' => (string) $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
                'email_verified_at' => $user->email_verified_at ?? now(),
                'terakhir_aktif_pada' => now(),
            ])->save();

            return $this->loginRedirect($user);
        } catch (Throwable $exception) {
            Log::error('Google OAuth callback gagal.', [
                'exception' => $exception,
            ]);

            return redirect()->away(
                rtrim((string) config('kampusjasa.frontend_url'), '/').'/login?error=google',
            );
        }
    }

    private function loginRedirect(User $user): RedirectResponse
    {
        $token = $this->tokens->issueAccessToken($user, 'google-web')['token'];

        return redirect()->away(
            rtrim((string) config('kampusjasa.frontend_url'), '/').'/auth/callback?token='.urlencode($token),
        );
    }
}
