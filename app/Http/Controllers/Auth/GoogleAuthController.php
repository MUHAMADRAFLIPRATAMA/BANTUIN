<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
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
                $user = User::create([
                    'nama' => trim((string) ($googleUser->getName() ?: $email)),
                    'email' => $email,
                    'google_id' => (string) $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                ]);

                $user->forceFill([
                    'email_verified_at' => now(),
                    'terakhir_aktif_pada' => now(),
                ])->save();
            } else {
                $user->forceFill([
                    'google_id' => (string) $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    'email_verified_at' => $user->email_verified_at ?? now(),
                    'terakhir_aktif_pada' => now(),
                ])->save();
            }

            $token = $this->tokens->issueAccessToken($user, 'google-web')['token'];

            return redirect()->away(
                rtrim((string) config('kampusjasa.frontend_url'), '/').'/auth/callback?token='.urlencode($token),
            );
        } catch (Throwable $exception) {
            Log::error('Google OAuth callback gagal.', [
                'exception' => $exception,
            ]);

            return redirect()->away(
                rtrim((string) config('kampusjasa.frontend_url'), '/').'/login?error=google',
            );
        }
    }
}
