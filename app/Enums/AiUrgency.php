<?php

declare(strict_types=1);

namespace App\Enums;

enum AiUrgency: string
{
    case Rendah = 'rendah';
    case Sedang = 'sedang';
    case Tinggi = 'tinggi';
}
