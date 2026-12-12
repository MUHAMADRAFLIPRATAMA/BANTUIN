<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Jejak audit append-only (FR-K12, NFR-25). Tidak boleh diubah atau dihapus.
 *
 * @property int $id
 * @property int|null $aktor_id
 * @property string $aksi
 * @property string $entitas
 * @property string|null $entitas_id
 * @property array<string, mixed>|null $data_sebelum
 * @property array<string, mixed>|null $data_sesudah
 * @property string|null $ip
 * @property string|null $user_agent
 * @property Carbon $created_at
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'audit_log';

    protected $fillable = [
        'aktor_id',
        'aksi',
        'entitas',
        'entitas_id',
        'data_sebelum',
        'data_sesudah',
        'ip',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'data_sebelum' => 'array',
            'data_sesudah' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function aktor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aktor_id');
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('audit_log bersifat append-only dan tidak boleh diubah.');
        });

        static::deleting(function (): never {
            throw new LogicException('audit_log bersifat append-only dan tidak boleh dihapus.');
        });
    }
}
