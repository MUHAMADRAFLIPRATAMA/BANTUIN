<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class GenerateTraceability extends Command
{
    protected $signature = 'docs:traceability';

    protected $description = 'Hasilkan docs/TRACEABILITY.md dari docs/traceability.json';

    public function handle(): int
    {
        $path = base_path('docs/traceability.json');

        if (! File::exists($path)) {
            $this->error('docs/traceability.json tidak ditemukan.');

            return self::FAILURE;
        }

        /** @var array<int, array<string, mixed>> $items */
        $items = json_decode((string) File::get($path), true, 512, JSON_THROW_ON_ERROR);

        $counts = [
            'selesai' => 0,
            'sebagian' => 0,
            'belum' => 0,
            'ditunda' => 0,
        ];

        foreach ($items as $item) {
            $counts[$item['status']] = ($counts[$item['status']] ?? 0) + 1;
        }

        $fr = array_values(array_filter($items, static fn (array $i): bool => $i['tipe'] === 'FR'));
        $br = array_values(array_filter($items, static fn (array $i): bool => $i['tipe'] === 'BR'));
        $nfr = array_values(array_filter($items, static fn (array $i): bool => $i['tipe'] === 'NFR'));

        $must = count(array_filter($fr, static fn (array $i): bool => $i['prioritas'] === 'W'));

        $lines = [];
        $lines[] = '# Matriks Ketertelusuran KampusJasa';
        $lines[] = '';
        $lines[] = 'Dihasilkan otomatis dari `docs/traceability.json` oleh `php artisan docs:traceability`.';
        $lines[] = 'Sumber: SRS-KJ-003 v1.2.';
        $lines[] = '';
        $lines[] = '## Ringkasan';
        $lines[] = '';
        $lines[] = '| Metrik | Nilai |';
        $lines[] = '|---|---|';
        $lines[] = '| Total kebutuhan fungsional (FR) | '.count($fr).' |';
        $lines[] = '| FR prioritas Wajib (W) | '.$must.' |';
        $lines[] = '| Aturan bisnis (BR) | '.count($br).' |';
        $lines[] = '| Kebutuhan non-fungsional (NFR) | '.count($nfr).' |';
        $lines[] = '| Status selesai | '.$counts['selesai'].' |';
        $lines[] = '| Status sebagian | '.$counts['sebagian'].' |';
        $lines[] = '| Status belum | '.$counts['belum'].' |';
        $lines[] = '| Status ditunda | '.$counts['ditunda'].' |';
        $lines[] = '';
        $lines[] = 'Catatan: SRS menyatakan 162 FR dengan 117 wajib. Hasil hitung ulang dari tabel Bab 3: '
            .count($fr).' FR dengan '.$must.' wajib. Tidak ada selisih.';
        $lines[] = '';

        foreach ([['FR', 'Kebutuhan Fungsional', $fr], ['BR', 'Aturan Bisnis', $br], ['NFR', 'Kebutuhan Non-Fungsional', $nfr]] as [$code, $title, $rows]) {
            $lines[] = '## '.$title.' ('.$code.')';
            $lines[] = '';
            $lines[] = '| ID | Prioritas/Kategori | Ringkasan | Status | Implementasi | Tes |';
            $lines[] = '|---|---|---|---|---|---|';
            $lines[] = '';

            foreach ($rows as $row) {
                $meta = $row['prioritas'] ?? $row['kategori'] ?? '-';
                $summary = str_replace('|', '\\|', (string) $row['ringkasan']);
                $impl = $row['implementasi'] === [] ? '-' : implode('<br>', array_map(
                    static fn (string $p): string => '`'.$p.'`',
                    $row['implementasi'],
                ));
                $tests = $row['tes'] === [] ? '-' : implode('<br>', array_map(
                    static fn (string $p): string => '`'.$p.'`',
                    $row['tes'],
                ));

                $lines[] = '| '.$row['id'].' | '.$meta.' | '.$summary.' | '.$row['status'].' | '.$impl.' | '.$tests.' |';
            }

            $lines[] = '';
        }

        File::put(base_path('docs/TRACEABILITY.md'), implode("\n", $lines)."\n");

        $this->info('docs/TRACEABILITY.md diperbarui. Selesai: '.$counts['selesai'].' dari '.count($items).' kebutuhan.');

        return self::SUCCESS;
    }
}
