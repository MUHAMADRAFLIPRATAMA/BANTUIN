<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Enums\TermsContext;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuthService;
use App\Services\TermsService;
use App\Services\TokenService;
use App\Support\ApiResponse;
use App\Support\Time;
use App\Support\UniqueViolation;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUserContract;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Throwable;

class GoogleAuthController extends Controller
{
    public function __construct(
        private readonly TokenService $tokens,
        private readonly AuthService $auth,
        private readonly TermsService $terms,
    ) {}

    public function redirect(): RedirectResponse
    {
        $state = Str::random(64);
        Cache::put('google-oauth:'.$state, true, now()->addMinutes(10));

        /** @var AbstractProvider $provider */
        $provider = Socialite::driver('google');

        return $provider->stateless()->with(['state' => $state])->redirect();
    }

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'state' => ['required', 'string', 'size:64'],
            'role' => ['required', 'in:penyedia,pencari'],
            'terms_version_id' => ['required', 'string', 'exists:terms_version,public_id'],
            'setuju' => ['required', 'accepted'],
        ]);

        $google = Cache::pull('google-registration:'.$validated['state']);

        if (! is_array($google)) {
            return ApiResponse::error('Sesi registrasi Google sudah kedaluwarsa.', 422, 'GOOGLE_REGISTRATION_EXPIRED');
        }

        if (($google['email_verified'] ?? false) !== true) {
            return ApiResponse::error('Email Google belum terverifikasi.', 422, 'GOOGLE_EMAIL_UNVERIFIED');
        }

        $currentTerms = $this->terms->requireCurrentVersion();

        if ($currentTerms->public_id !== $validated['terms_version_id']) {
            return ApiResponse::error('Anda harus menyetujui Syarat dan Ketentuan versi terbaru.', 422, 'TERMS_NOT_ACCEPTED');
        }

        $role = $validated['role'] === 'penyedia' ? Role::Jasa : Role::User;
        $googleId = (string) ($google['google_id'] ?? '');
        $email = mb_strtolower(trim((string) ($google['email'] ?? '')));

        if ($googleId === '' || $email === '') {
            return ApiResponse::error('Data registrasi Google tidak lengkap.', 422, 'GOOGLE_REGISTRATION_INVALID');
        }

        $identity = $this->findGoogleAccount($googleId, $email);

        if ($identity['conflict']) {
            return ApiResponse::error(
                'Identitas Google atau email sudah terikat ke akun lain. Hubungi dukungan.',
                409,
                'GOOGLE_ACCOUNT_CONFLICT',
            );
        }

        $user = $identity['user'];

        if ($user !== null && ! $user->status->canTransact()) {
            return ApiResponse::error('Akun Anda sedang dibatasi.', 403, 'ACCOUNT_RESTRICTED');
        }

        $isNewUser = $user === null;
        $isLinking = $user !== null && $user->google_id === null;

        if ($isNewUser) {
            try {
                $user = User::create([
                    'nama' => $google['nama'],
                    'email' => $email,
                    'google_id' => $googleId,
                    'avatar' => $google['avatar'],
                ]);
            } catch (QueryException $exception) {
                if (UniqueViolation::is($exception)) {
                    return ApiResponse::error(
                        'Identitas Google atau email sudah terikat ke akun lain. Hubungi dukungan.',
                        409,
                        'GOOGLE_ACCOUNT_CONFLICT',
                    );
                }

                throw $exception;
            }

            $user = $this->auth->switchRole($user, $role);
        }

        $user->forceFill([
            'google_id' => $googleId,
            'avatar' => $google['avatar'],
            'role_aktif' => $isNewUser ? $role : $user->role_aktif,
            'email_verified_at' => $user->email_verified_at ?? now(),
            'terakhir_aktif_pada' => now(),
        ])->save();

        $this->terms->accept($user, $currentTerms, TermsContext::Registrasi);

        if ($isLinking) {
            $this->tokens->revokeAllForUser($user);
        }

        $session = $this->auth->issueSession($user, 'google-web');

        return ApiResponse::success(
            $this->sessionPayload($user, $session) + ['role' => $user->role_aktif->value],
            'Registrasi Google berhasil.',
        );
    }

    public function callback(Request $request): RedirectResponse
    {
        $state = (string) $request->query('state', '');

        if (strlen($state) !== 64 || ! Cache::pull('google-oauth:'.$state)) {
            return redirect()->away(rtrim((string) config('kampusjasa.frontend_url'), '/').'/auth?error=google_state');
        }

        $code = (string) $request->query('code', '');

        if ($request->filled('error') || $code === '') {
            return redirect()->away(rtrim((string) config('kampusjasa.frontend_url'), '/').'/auth?error=google_cancel');
        }

        try {
            /** @var AbstractProvider $provider */
            $provider = Socialite::driver('google');
            $googleUser = $provider->stateless()->user();
            $email = mb_strtolower(trim((string) $googleUser->getEmail()));

            if ($email === '' || trim((string) $googleUser->getId()) === '') {
                throw new \RuntimeException('Data akun Google tidak lengkap.');
            }

            if (! $this->googleEmailIsVerified($googleUser)) {
                return redirect()->away(rtrim((string) config('kampusjasa.frontend_url'), '/').'/auth?error=google_email_unverified');
            }

            $googleId = (string) $googleUser->getId();
            $identity = $this->findGoogleAccount($googleId, $email);

            if ($identity['conflict']) {
                return redirect()->away(rtrim((string) config('kampusjasa.frontend_url'), '/').'/auth?error=google_account_conflict');
            }

            $user = $identity['user'];

            if ($user === null) {
                $state = Str::random(64);
                Cache::put('google-registration:'.$state, [
                    'google_id' => $googleId,
                    'nama' => trim((string) ($googleUser->getName() ?: $email)),
                    'email' => $email,
                    'avatar' => $googleUser->getAvatar(),
                    'email_verified' => true,
                ], now()->addMinutes(10));

                return redirect()->away(
                    rtrim((string) config('kampusjasa.frontend_url'), '/').'/register/google?state='.urlencode($state),
                );
            }

            if (! $user->status->canTransact()) {
                return redirect()->away(rtrim((string) config('kampusjasa.frontend_url'), '/').'/auth?error=google_account_restricted');
            }

            $isLinking = $user->google_id === null;

            $user->forceFill([
                'google_id' => $googleId,
                'avatar' => $googleUser->getAvatar(),
                'email_verified_at' => $user->email_verified_at ?? now(),
                'terakhir_aktif_pada' => now(),
            ])->save();

            return $this->loginRedirect($user, $isLinking);
        } catch (Throwable $exception) {
            Log::error('google_callback_failed', [
                'exception' => get_class($exception),
                'message' => substr($exception->getMessage(), 0, 300),
                'phase' => $exception instanceof ClientException ? 'google_token_exchange' : 'post_exchange_or_callback',
            ]);

            return redirect()->away(
                rtrim((string) config('kampusjasa.frontend_url'), '/').'/auth?error=google_exchange',
            );
        }
    }

    /**
     * @return array{user: User|null, conflict: bool}
     */
    private function findGoogleAccount(string $googleId, string $email): array
    {
        $email = mb_strtolower(trim($email));
        $byGoogleId = User::query()->where('google_id', $googleId)->first();
        $byEmail = User::query()->where('email', $email)->first();

        if ($byGoogleId !== null && $byEmail !== null && $byGoogleId->id !== $byEmail->id) {
            return ['user' => null, 'conflict' => true];
        }

        $user = $byGoogleId ?? $byEmail;

        if ($user === null) {
            return ['user' => null, 'conflict' => false];
        }

        if ($user->google_id !== null && $user->google_id !== $googleId) {
            return ['user' => null, 'conflict' => true];
        }

        // A verified Google email may link only to an already verified local account.
        if ($byGoogleId === null && $user->email_verified_at === null) {
            return ['user' => null, 'conflict' => true];
        }

        return ['user' => $user, 'conflict' => false];
    }

    private function googleEmailIsVerified(SocialiteUserContract $googleUser): bool
    {
        $raw = (array) $googleUser->getRaw();

        return ($raw['email_verified'] ?? $raw['verified_email'] ?? false) === true;
    }

    public function exchange(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:64'],
        ]);

        $payload = Cache::pull('google-session:'.$validated['code']);

        if (! is_array($payload) || ! isset($payload['user_id'], $payload['session']) || ! is_array($payload['session'])) {
            return ApiResponse::error('Sesi Google sudah kedaluwarsa atau sudah digunakan.', 422, 'GOOGLE_SESSION_EXPIRED');
        }

        $user = User::query()->find($payload['user_id']);

        if ($user === null) {
            return ApiResponse::error('Akun Google tidak ditemukan.', 404, 'NOT_FOUND');
        }

        if (! $user->status->canTransact()) {
            return ApiResponse::error('Akun Anda sedang dibatasi.', 403, 'ACCOUNT_RESTRICTED');
        }

        return ApiResponse::success(
            $this->sessionPayload($user, $payload['session']),
            'Sesi Google berhasil diverifikasi.',
        );
    }

    /**
     * @param  array{access_token: string, access_expires_at: mixed, refresh_token: string}  $session
     * @return array<string, mixed>
     */
    private function sessionPayload(User $user, array $session): array
    {
        // Newly created users do not have database defaults (notably status)
        // in their in-memory attributes until they are refreshed.
        $user->refresh()->loadMissing('penyediaProfil');

        return [
            'user' => (new UserResource($user))->resolve(),
            'token' => [
                'access_token' => $session['access_token'],
                'token_type' => 'Bearer',
                'expires_at' => Time::toApi(\Illuminate\Support\Carbon::parse($session['access_expires_at'])),
                'refresh_token' => $session['refresh_token'],
                'refresh_expires_at' => Time::toApi(now()->addDays((int) config('kampusjasa.auth.refresh_token_ttl_days', 30))),
            ],
        ];
    }

    private function loginRedirect(User $user, bool $revokeExistingSessions = false): RedirectResponse
    {
        if (! $user->status->canTransact()) {
            return redirect()->away(rtrim((string) config('kampusjasa.frontend_url'), '/').'/auth?error=google_account_restricted');
        }

        if ($revokeExistingSessions) {
            $this->tokens->revokeAllForUser($user);
        }

        $session = $this->auth->issueSession($user, 'google-web');
        $code = Str::random(64);

        Cache::put('google-session:'.$code, [
            'user_id' => $user->id,
            'session' => [
                'access_token' => $session['access_token'],
                'access_expires_at' => \Illuminate\Support\Carbon::parse($session['access_expires_at'])->toIso8601String(),
                'refresh_token' => $session['refresh_token'],
            ],
        ], now()->addMinutes(5));

        return redirect()->away(
            rtrim((string) config('kampusjasa.frontend_url'), '/').'/auth/callback?code='.rawurlencode($code),
        );
    }
}
