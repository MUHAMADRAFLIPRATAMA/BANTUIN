<?php

declare(strict_types=1);

namespace App\Enums;

enum AiGuardrailFlag: string
{
    case Lolos = 'lolos';
    case Ditolak = 'ditolak';
    case PiiTersamar = 'pii_tersamar';
    case LuarLingkup = 'luar_lingkup';
    case KeyakinanRendah = 'keyakinan_rendah';
    case TopikDiblokir = 'topik_diblokir';
    case KegagalanLayanan = 'kegagalan_layanan';

    public function label(): string
    {
        return match ($this) {
            self::Lolos => 'Lolos',
            self::Ditolak => 'Ditolak Guardrail',
            self::PiiTersamar => 'PII Tersamar',
            self::LuarLingkup => 'Di Luar Lingkup',
            self::KeyakinanRendah => 'Keyakinan Rendah',
            self::TopikDiblokir => 'Topik Diblokir',
            self::KegagalanLayanan => 'Kegagalan Layanan',
        };
    }
}
