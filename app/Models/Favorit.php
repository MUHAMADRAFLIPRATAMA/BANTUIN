<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $jasa_id
 */
class Favorit extends Model
{
    protected $table = 'favorit';

    protected $fillable = [
        'user_id',
        'jasa_id',
    ];

    /**
     * @return BelongsTo<Jasa, $this>
     */
    public function jasa(): BelongsTo
    {
        return $this->belongsTo(Jasa::class, 'jasa_id');
    }
}
