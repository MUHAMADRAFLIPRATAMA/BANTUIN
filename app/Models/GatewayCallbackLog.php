<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $vendor
 * @property string|null $referensi_gateway
 * @property bool $tanda_tangan_valid
 * @property array<string, mixed> $payload_mentah
 * @property string|null $ip
 * @property Carbon $diterima_pada
 * @property Carbon|null $diproses_pada
 * @property string|null $hasil
 */
class GatewayCallbackLog extends Model
{
    protected $table = 'gateway_callback_log';

    protected $fillable = [
        'vendor',
        'referensi_gateway',
        'tanda_tangan_valid',
        'payload_mentah',
        'ip',
        'diterima_pada',
        'diproses_pada',
        'hasil',
    ];

    protected function casts(): array
    {
        return [
            'tanda_tangan_valid' => 'boolean',
            'payload_mentah' => 'array',
            'diterima_pada' => 'datetime',
            'diproses_pada' => 'datetime',
        ];
    }
}
