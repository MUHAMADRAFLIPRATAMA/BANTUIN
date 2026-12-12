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
        Schema::create('percakapan', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('pesanan_id')->unique()->constrained('pesanan')->cascadeOnDelete();
            $table->string('status', 20)->default('aktif');
            $table->timestamp('ditutup_pada')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('pesan', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('percakapan_id')->constrained('percakapan')->cascadeOnDelete();
            $table->foreignId('pengirim_id')->constrained('users')->cascadeOnDelete();
            $table->text('isi')->nullable();
            $table->string('lampiran_path')->nullable();
            $table->timestamp('dibaca_pada')->nullable();
            $table->boolean('ditandai_pelanggaran')->default(false);
            $table->timestamps();

            $table->index(['percakapan_id', 'id']);
            $table->index('ditandai_pelanggaran');
        });

        Schema::create('pelanggaran', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('jenis', 60);
            $table->string('tingkat', 20)->default('ringan');
            $table->text('bukti')->nullable();
            $table->string('sumber', 40)->default('chat');
            $table->string('status', 20)->default('tercatat');
            $table->foreignId('pesan_id')->nullable()->constrained('pesan')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
            $table->index('tingkat');
        });

        Schema::create('notifikasi', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('tipe', 60);
            $table->string('judul', 150);
            $table->text('isi');
            $table->jsonb('data')->nullable();
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'dibaca_pada']);
            $table->index('created_at');
        });

        Schema::create('preferensi_notifikasi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('kanal', 20);
            $table->string('tipe', 60);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'kanal', 'tipe']);
        });

        Schema::create('ulasan', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('pesanan_id')->unique()->constrained('pesanan')->cascadeOnDelete();
            $table->foreignId('penulis_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('komentar')->nullable();
            $table->string('foto_path')->nullable();
            $table->jsonb('tags')->nullable();
            $table->text('balasan')->nullable();
            $table->timestamp('dibalas_pada')->nullable();
            $table->boolean('disembunyikan')->default(false);
            $table->text('alasan_sembunyi')->nullable();
            $table->timestamps();

            $table->index(['penulis_id']);
            $table->index('rating');
            $table->index('disembunyikan');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE ulasan ADD CONSTRAINT ulasan_rating_range CHECK (rating BETWEEN 1 AND 5)');
            DB::statement('CREATE RULE pelanggaran_no_delete AS ON DELETE TO pelanggaran DO INSTEAD NOTHING');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP RULE IF EXISTS pelanggaran_no_delete ON pelanggaran');
        }

        Schema::dropIfExists('ulasan');
        Schema::dropIfExists('preferensi_notifikasi');
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('pelanggaran');
        Schema::dropIfExists('pesan');
        Schema::dropIfExists('percakapan');
    }
};
