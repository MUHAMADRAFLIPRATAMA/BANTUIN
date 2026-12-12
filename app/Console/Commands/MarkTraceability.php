<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class MarkTraceability extends Command
{
    protected $signature = 'docs:mark
        {id : ID kebutuhan, mis. FR-A01, BR-03, NFR-08}
        {status : belum|sebagian|selesai|ditunda}
        {--impl=* : Path file implementasi (boleh berulang)}
        {--test=* : Path file tes (boleh berulang)}';

    protected $description = 'Perbarui status ketertelusuran satu kebutuhan pada docs/traceability.json';

    public function handle(): int
    {
        $path = base_path('docs/traceability.json');

        if (! File::exists($path)) {
            $this->error('docs/traceability.json tidak ditemukan.');

            return self::FAILURE;
        }

        $status = (string) $this->argument('status');
        $allowed = ['belum', 'sebagian', 'selesai', 'ditunda'];

        if (! in_array($status, $allowed, true)) {
            $this->error('Status harus salah satu dari: '.implode(', ', $allowed));

            return self::FAILURE;
        }

        $id = (string) $this->argument('id');
        /** @var array<int, array<string, mixed>> $items */
        $items = json_decode((string) File::get($path), true, 512, JSON_THROW_ON_ERROR);

        $found = false;

        foreach ($items as $index => $item) {
            if ($item['id'] !== $id) {
                continue;
            }

            $items[$index]['status'] = $status;
            $impl = array_values(array_filter((array) $this->option('impl')));
            $tests = array_values(array_filter((array) $this->option('test')));

            if ($impl !== []) {
                $items[$index]['implementasi'] = array_values(array_unique(array_merge($items[$index]['implementasi'], $impl)));
            }

            if ($tests !== []) {
                $items[$index]['tes'] = array_values(array_unique(array_merge($items[$index]['tes'], $tests)));
            }

            $found = true;
            break;
        }

        if (! $found) {
            $this->error("ID {$id} tidak ditemukan.");

            return self::FAILURE;
        }

        File::put($path, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $this->info("{$id} -> {$status}");

        return self::SUCCESS;
    }
}
