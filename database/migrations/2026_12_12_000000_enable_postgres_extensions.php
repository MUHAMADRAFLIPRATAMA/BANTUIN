<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Ekstensi pendukung pencarian teks (fallback tanpa pgvector).
        foreach (['pg_trgm', 'unaccent'] as $extension) {
            try {
                DB::statement(sprintf('CREATE EXTENSION IF NOT EXISTS %s', $extension));
            } catch (Throwable) {
                // Ekstensi tidak tersedia pada server ini; pencarian tetap berjalan
                // memakai LIKE/ILIKE. Dicatat pada docs/DECISIONS.md.
            }
        }

        // pgvector opsional (NFR: indeks vektor knowledge base).
        try {
            DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
        } catch (Throwable) {
            // Tidak tersedia; fallback full-text/trigram dipakai.
        }
    }

    public function down(): void
    {
        // Ekstensi tidak dihapus agar tidak merusak objek lain.
    }
};
