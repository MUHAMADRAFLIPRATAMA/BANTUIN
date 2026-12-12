<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\LayananTerlarang;
use Illuminate\Support\Str;

/**
 * Validasi otomatis terhadap daftar layanan terlarang (FR-C10, FR-E09,
 * FR-M05, BR-19). Daftar dikelola admin dan dapat diubah tanpa deploy.
 */
final class ForbiddenContentChecker
{
    /**
     * @return array{kategori: string, kata_kunci: string}|null
     */
    public function detect(string ...$texts): ?array
    {
        $haystack = Str::lower(implode(' ', array_filter($texts)));

        if (trim($haystack) === '') {
            return null;
        }

        $rules = LayananTerlarang::query()->where('aktif', true)->get();

        foreach ($rules as $rule) {
            foreach ($rule->keywords() as $keyword) {
                $needle = Str::lower($keyword);

                if ($needle !== '' && str_contains($haystack, $needle)) {
                    return ['kategori' => $rule->kategori, 'kata_kunci' => $keyword];
                }
            }
        }

        return null;
    }

    public function assertAllowed(string ...$texts): void
    {
        $match = $this->detect(...$texts);

        if ($match !== null) {
            throw new BusinessException(
                sprintf(
                    'Konten terdeteksi sebagai layanan terlarang (%s: "%s").',
                    $match['kategori'],
                    $match['kata_kunci'],
                ),
                'FORBIDDEN_SERVICE',
                422,
                meta: $match,
            );
        }
    }
}
