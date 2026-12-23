<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Access token Sanctum berumur pendek + refresh token opaque ber-rotasi.
 * Deteksi pemakaian ulang refresh token mencabut seluruh family (FR-A03).
 */
final class TokenService
{
    /**
     * @return array{token: string, expires_at: Carbon, access_token_id: int}
     */
    public function issueAccessToken(User $user, string $deviceName): array
    {
        $expiresAt = now()->addMinutes((int) config('kampusjasa.auth.access_token_ttl_minutes', 30));

        $token = $user->createToken(
            $deviceName !== '' ? $deviceName : 'api',
            ['*'],
            $expiresAt,
        );

        return [
            'token' => $token->plainTextToken,
            'expires_at' => $expiresAt,
            'access_token_id' => (int) $token->accessToken->getKey(),
        ];
    }

    /**
     * @return array{plain: string, model: RefreshToken}
     */
    public function issueRefreshToken(User $user, ?string $familyId = null, ?int $accessTokenId = null): array
    {
        $plain = Str::random(80);

        $model = RefreshToken::create([
            'user_id' => $user->id,
            'access_token_id' => $accessTokenId,
            'family_id' => $familyId ?? (string) Str::ulid(),
            'token_hash' => hash('sha256', $plain),
            'expires_at' => now()->addDays((int) config('kampusjasa.auth.refresh_token_ttl_days', 30)),
            'ip' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 500),
        ]);

        return ['plain' => $plain, 'model' => $model];
    }

    /**
     * @return array{user: User, access_token: string, access_expires_at: Carbon, refresh_token: string}
     *
     * @throws BusinessException
     */
    public function rotateRefreshToken(string $plainRefreshToken, string $deviceName): array
    {
        $outcome = DB::transaction(function () use ($plainRefreshToken, $deviceName): array {
            $model = RefreshToken::query()
                ->where('token_hash', hash('sha256', $plainRefreshToken))
                ->lockForUpdate()
                ->first();

            if ($model === null) {
                return ['error' => 'invalid'];
            }

            if ($model->revoked_at !== null) {
                return ['error' => 'reuse', 'family_id' => $model->family_id];
            }

            if ($model->expires_at->isPast()) {
                return ['error' => 'expired'];
            }

            $user = $model->user;

            if ($user === null || ! $user->status->canTransact()) {
                return ['error' => 'restricted'];
            }

            // Legacy rows have no safe way to associate activity with a device.
            // Fail closed instead of leaving an unbounded renewable session.
            if ($model->access_token_id === null) {
                return ['error' => 'legacy', 'family_id' => $model->family_id];
            }

            $idleMinutes = (int) config('kampusjasa.auth.idle_timeout_minutes', 30);
            $lastActivity = $this->lastActivity($model);

            if ($lastActivity !== null && time() - $lastActivity > ($idleMinutes * 60)) {
                return [
                    'error' => 'idle',
                    'family_id' => $model->family_id,
                    'access_token_id' => $model->access_token_id,
                ];
            }

            $access = $this->issueAccessToken($user, $deviceName);
            $rotated = $this->issueRefreshToken($user, $model->family_id, $access['access_token_id']);

            $model->revoked_at = now();
            $model->replaced_by_id = $rotated['model']->id;
            $model->save();

            $user->tokens()->whereKey($model->access_token_id)->delete();

            return [
                'user' => $user,
                'access_token' => $access['token'],
                'access_expires_at' => $access['expires_at'],
                'refresh_token' => $rotated['plain'],
            ];
        });

        if (isset($outcome['error'])) {
            if (in_array($outcome['error'], ['reuse', 'idle', 'legacy'], true)) {
                $this->revokeFamily((string) $outcome['family_id']);
            }

            if ($outcome['error'] === 'reuse') {
                throw new BusinessException(
                    'Refresh token sudah tidak berlaku. Silakan masuk kembali.',
                    'REFRESH_TOKEN_REUSED',
                    401,
                );
            }

            if ($outcome['error'] === 'idle') {
                PersonalAccessToken::query()->whereKey($outcome['access_token_id'])->delete();

                throw new BusinessException(
                    'Sesi berakhir karena tidak ada aktivitas. Silakan masuk kembali.',
                    'SESSION_IDLE',
                    401,
                );
            }

            if ($outcome['error'] === 'legacy') {
                throw new BusinessException(
                    'Sesi lama tidak dapat diverifikasi. Silakan masuk kembali.',
                    'REFRESH_TOKEN_INVALID',
                    401,
                );
            }

            if ($outcome['error'] === 'expired') {
                throw new BusinessException(
                    'Sesi sudah kedaluwarsa. Silakan masuk kembali.',
                    'REFRESH_TOKEN_EXPIRED',
                    401,
                );
            }

            if ($outcome['error'] === 'restricted') {
                throw new BusinessException(
                    'Akun tidak dapat melanjutkan sesi.',
                    'ACCOUNT_RESTRICTED',
                    403,
                );
            }

            throw new BusinessException(
                'Refresh token tidak valid. Silakan masuk kembali.',
                'REFRESH_TOKEN_INVALID',
                401,
            );
        }

        return $outcome;
    }

    private function lastActivity(RefreshToken $model): ?int
    {
        $cached = Cache::get('auth:activity:'.$model->access_token_id);

        if ($cached !== null) {
            return (int) $cached;
        }

        $accessToken = PersonalAccessToken::query()->find($model->access_token_id);

        if ($accessToken?->last_used_at !== null) {
            return $accessToken->last_used_at->getTimestamp();
        }

        return $model->created_at?->getTimestamp();
    }

    public function revokeFamily(string $familyId): void
    {
        $accessTokenIds = RefreshToken::query()
            ->where('family_id', $familyId)
            ->whereNotNull('access_token_id')
            ->pluck('access_token_id');

        RefreshToken::query()
            ->where('family_id', $familyId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        if ($accessTokenIds->isNotEmpty()) {
            PersonalAccessToken::query()->whereIn('id', $accessTokenIds)->delete();
        }
    }

    public function revokeAllForUser(User $user): void
    {
        RefreshToken::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $user->tokens()->delete();
    }

    public function revokeRefreshForAccessToken(User $user, int $accessTokenId): void
    {
        $refresh = RefreshToken::query()
            ->where('user_id', $user->id)
            ->where('access_token_id', $accessTokenId)
            ->first();

        if ($refresh !== null) {
            $this->revokeFamily($refresh->family_id);

            return;
        }

        // Without a mapping, revoke every renewable session for this user.
        RefreshToken::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    public function revokeCurrentAccessToken(User $user): void
    {
        $user->revokeCurrentToken();
    }
}
