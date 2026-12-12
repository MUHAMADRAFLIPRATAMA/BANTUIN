<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Penulis jejak audit. Nilai sensitif disamarkan sebelum disimpan.
 */
final class AuditLogger
{
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'password_hash',
        'token',
        'access_token',
        'refresh_token',
        'otp',
        'otp_hash',
        'nomor',
        'no_whatsapp',
        'foto_ktm',
        'foto_selfie',
        'secret',
        'api_key',
        'signature',
        'tanda_tangan',
        'payload_mentah',
    ];

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function log(
        string $aksi,
        string $entitas,
        string|int|null $entitasId = null,
        ?array $before = null,
        ?array $after = null,
        ?User $actor = null,
    ): AuditLog {
        $actor ??= Auth::user();

        return AuditLog::create([
            'aktor_id' => $actor?->id,
            'aksi' => $aksi,
            'entitas' => $entitas,
            'entitas_id' => $entitasId === null ? null : (string) $entitasId,
            'data_sebelum' => $this->mask($before),
            'data_sesudah' => $this->mask($after),
            'ip' => $this->clientIp(),
            'user_agent' => substr((string) Request::userAgent(), 0, 500),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $before
     */
    public function logModelChange(string $aksi, Model $model, ?array $before = null): AuditLog
    {
        return $this->log(
            $aksi,
            $model->getTable(),
            $model->getKey(),
            $before,
            $model->attributesToArray(),
        );
    }

    /**
     * @param  array<string, mixed>|null  $data
     * @return array<string, mixed>|null
     */
    private function mask(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        foreach ($data as $key => $value) {
            $lower = strtolower((string) $key);

            if (in_array($lower, self::SENSITIVE_KEYS, true)) {
                $data[$key] = '***';

                continue;
            }

            if (is_array($value)) {
                $data[$key] = $this->mask($value);
            }
        }

        return $data;
    }

    private function clientIp(): ?string
    {
        $ip = Request::ip();

        return $ip === null ? null : substr($ip, 0, 45);
    }
}
