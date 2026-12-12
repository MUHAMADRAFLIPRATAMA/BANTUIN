<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $vendor
 * @property string $tipe
 * @property string $pesan
 * @property Carbon $terjadi_pada
 * @property Carbon|null $selesai_pada
 */
class GatewayInsiden extends Model
{
    protected $table = 'gateway_insiden';

    protected $fillable = [
        'vendor',
        'tipe',
        'pesan',
        'terjadi_pada',
        'selesai_pada',
    ];

    protected function casts(): array
    {
        return [
            'terjadi_pada' => 'datetime',
            'selesai_pada' => 'datetime',
        ];
    }
}
