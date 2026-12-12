<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Access token Sanctum berumur pendek + refresh token opaque ber-rotasi.
 * Deteksi pemakaian ulang refresh token mencabut seluruh family (FR-A03).
 */
final class TokenService
{
    /**
     * @return array{token: string, expires_at: Carbon}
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
        ];
    }

    /**
     * @return array{plain: string, model: RefreshToken}
     */
    public function issueRefreshToken(User $user, ?string $familyId = null): array
    {
        $plain = Str::random(80);

        $model = RefreshToken::create([
            'user_id' => $user->id,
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

            $rotated = $this->issueRefreshToken($user, $model->family_id);

            $model->revoked_at = now();
            $model->replaced_by_id = $rotated['model']->id;
            $model->save();

            $access = $this->issueAccessToken($user, $deviceName);

            return [
                'user' => $user,
                'access_token' => $access['token'],
                'access_expires_at' => $access['expires_at'],
                'refresh_token' => $rotated['plain'],
            ];
        });

        if (isset($outcome['error'])) {
            if ($outcome['error'] === 'reuse') {
                $this->revokeFamily((string) $outcome['family_id']);

                throw new BusinessException(
                    'Refresh token sudah tidak berlaku. Silakan masuk kembali.',
                    'REFRESH_TOKEN_REUSED',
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

    public function revokeFamily(string $familyId): void
    {
        RefreshToken::query()
            ->where('family_id', $familyId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    public function revokeAllForUser(User $user): void
    {
        RefreshToken::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $user->tokens()->delete();
    }

    public function revokeCurrentAccessToken(User $user): void
    {
        $user->revokeCurrentToken();
    }
}
