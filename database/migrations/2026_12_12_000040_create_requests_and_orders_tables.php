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
        Schema::create('permintaan_jasa', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kategori_id')->constrained('kategori')->restrictOnDelete();
            $table->string('judul', 150);
            $table->text('deskripsi');
            $table->bigInteger('anggaran')->nullable();
            $table->timestamp('tenggat');
            $table->foreignId('titik_temu_id')->nullable()->constrained('titik_temu')->nullOnDelete();
            $table->string('lokasi', 255)->nullable();
            $table->string('status', 20)->default('terbuka');
            $table->text('alasan_tutup')->nullable();
            $table->timestamps();

            $table->index(['status', 'tenggat']);
            $table->index(['kategori_id', 'status']);
            $table->index('user_id');
        });

        Schema::create('permintaan_foto', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('permintaan_id')->constrained('permintaan_jasa')->cascadeOnDelete();
            $table->string('path');
            $table->timestamps();
        });

        Schema::create('penawaran', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('permintaan_id')->constrained('permintaan_jasa')->cascadeOnDelete();
            $table->foreignId('penyedia_id')->constrained('users')->cascadeOnDelete();
            $table->bigInteger('harga');
            $table->unsignedInteger('durasi_menit');
            $table->text('catatan')->nullable();
            $table->string('status', 20)->default('menunggu');
            $table->timestamps();

            $table->unique(['permintaan_id', 'penyedia_id']);
            $table->index(['permintaan_id', 'status']);
        });

        Schema::create('pesanan', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('kode', 6)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('penyedia_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('jasa_id')->nullable()->constrained('jasa')->nullOnDelete();
            $table->foreignId('penawaran_id')->nullable()->unique()->constrained('penawaran')->nullOnDelete();
            $table->foreignId('kategori_id')->nullable()->constrained('kategori')->nullOnDelete();
            $table->foreignId('titik_temu_id')->constrained('titik_temu')->restrictOnDelete();
            $table->timestamp('jadwal_mulai');
            $table->string('alamat', 255)->nullable();
            $table->text('catatan')->nullable();
            $table->bigInteger('harga_jasa');
            $table->bigInteger('biaya_tambahan')->default(0);
            $table->bigInteger('biaya_layanan')->default(0);
            $table->bigInteger('diskon')->default(0);
            $table->bigInteger('total');
            $table->string('status', 20)->default('MENUNGGU_KONFIRMASI');
            $table->string('status_bayar', 20)->default('MENUNGGU');
            $table->decimal('komisi_persen', 5, 2)->default(7);
            $table->string('mdr_bearer', 20)->default('platform');
            $table->foreignId('terms_version_id')->nullable()->constrained('terms_version')->nullOnDelete();
            $table->timestamp('kadaluarsa_konfirmasi_pada')->nullable();
            $table->timestamp('kadaluarsa_bayar_pada')->nullable();
            $table->timestamp('diterima_pada')->nullable();
            $table->timestamp('dikerjakan_pada')->nullable();
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamp('ditutup_pada')->nullable();
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->bigInteger('refund_diminta')->default(0);
            $table->bigInteger('kompensasi_penyedia')->default(0);
            $table->text('alasan_batal')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reminder_h1_pada')->nullable();
            $table->timestamp('reminder_h2_pada')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['penyedia_id', 'status']);
            $table->index(['status', 'jadwal_mulai']);
            $table->index('jadwal_mulai');
        });

        Schema::create('pesanan_opsi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $table->foreignId('jasa_opsi_id')->nullable()->constrained('jasa_opsi')->nullOnDelete();
            $table->string('nama', 100);
            $table->bigInteger('harga');
            $table->timestamps();
        });

        Schema::create('pesanan_foto', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $table->string('path');
            $table->timestamps();
        });

        Schema::create('status_pesanan_log', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $table->string('status_lama', 20)->nullable();
            $table->string('status_baru', 20);
            $table->foreignId('aktor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aktor_peran', 20)->default('sistem');
            $table->text('catatan')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['pesanan_id', 'created_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE RULE status_pesanan_log_no_update AS ON UPDATE TO status_pesanan_log DO INSTEAD NOTHING');
            DB::statement('CREATE RULE status_pesanan_log_no_delete AS ON DELETE TO status_pesanan_log DO INSTEAD NOTHING');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP RULE IF EXISTS status_pesanan_log_no_update ON status_pesanan_log');
            DB::statement('DROP RULE IF EXISTS status_pesanan_log_no_delete ON status_pesanan_log');
        }

        Schema::dropIfExists('status_pesanan_log');
        Schema::dropIfExists('pesanan_foto');
        Schema::dropIfExists('pesanan_opsi');
        Schema::dropIfExists('pesanan');
        Schema::dropIfExists('penawaran');
        Schema::dropIfExists('permintaan_foto');
        Schema::dropIfExists('permintaan_jasa');
    }
};
