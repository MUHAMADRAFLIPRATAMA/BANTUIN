<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jasa', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('penyedia_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kategori_id')->constrained('kategori')->restrictOnDelete();
            $table->string('judul', 150);
            $table->text('deskripsi');
            $table->bigInteger('harga');
            $table->string('satuan', 20)->default('per_proyek');
            $table->unsignedInteger('durasi_menit')->default(60);
            $table->string('status', 20)->default('draf');
            $table->text('alasan_moderasi')->nullable();
            $table->boolean('harga_termasuk_biaya')->default(false);
            $table->unsignedInteger('dilihat')->default(0);
            $table->unsignedInteger('jumlah_dipesan')->default(0);
            $table->timestamps();

            $table->index(['status', 'kategori_id']);
            $table->index(['penyedia_id', 'status']);
            $table->index('harga');
            $table->index('dilihat');
        });

        Schema::create('jasa_foto', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jasa_id')->constrained('jasa')->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['jasa_id', 'urutan']);
        });

        Schema::create('jasa_opsi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jasa_id')->constrained('jasa')->cascadeOnDelete();
            $table->string('nama', 100);
            $table->bigInteger('harga_tambahan');
            $table->timestamps();
        });

        Schema::create('jadwal_jasa', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jasa_id')->constrained('jasa')->cascadeOnDelete();
            $table->unsignedTinyInteger('hari');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->unsignedInteger('kuota')->default(1);
            $table->timestamps();

            $table->index(['jasa_id', 'hari']);
        });

        Schema::create('jasa_area', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jasa_id')->constrained('jasa')->cascadeOnDelete();
            $table->foreignId('zona_id')->constrained('zona_layanan')->cascadeOnDelete();
            $table->foreignId('titik_temu_id')->nullable()->constrained('titik_temu')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['jasa_id', 'zona_id', 'titik_temu_id']);
            $table->index(['zona_id', 'jasa_id']);
        });

        Schema::create('portofolio', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('penyedia_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('jasa_id')->nullable()->constrained('jasa')->nullOnDelete();
            $table->string('judul', 120);
            $table->string('deskripsi', 500)->nullable();
            $table->string('foto');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['penyedia_id', 'urutan']);
        });

        Schema::create('favorit', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('jasa_id')->constrained('jasa')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'jasa_id']);
        });

        Schema::create('layanan_terlarang', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('kategori', 80);
            $table->text('kata_kunci');
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index('aktif');
        });

        if (DB::getDriverName() === 'pgsql') {
            $hasTrigram = DB::selectOne("SELECT 1 FROM pg_extension WHERE extname = 'pg_trgm'") !== null;

            if ($hasTrigram) {
                DB::statement('CREATE INDEX jasa_judul_trgm ON jasa USING gin (judul gin_trgm_ops)');
                DB::statement('CREATE INDEX jasa_deskripsi_trgm ON jasa USING gin (deskripsi gin_trgm_ops)');
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('layanan_terlarang');
        Schema::dropIfExists('favorit');
        Schema::dropIfExists('portofolio');
        Schema::dropIfExists('jasa_area');
        Schema::dropIfExists('jadwal_jasa');
        Schema::dropIfExists('jasa_opsi');
        Schema::dropIfExists('jasa_foto');
        Schema::dropIfExists('jasa');
    }
};
