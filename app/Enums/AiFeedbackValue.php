<?php

declare(strict_types=1);

namespace App\Enums;

enum AiFeedbackValue: string
{
    case Membantu = 'membantu';
    case TidakMembantu = 'tidak_membantu';
}
