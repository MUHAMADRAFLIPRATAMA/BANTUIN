<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voucher', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('kode', 40)->unique();
            $table->string('tipe', 20);
            $table->bigInteger('nilai');
            $table->bigInteger('min_transaksi')->default(0);
            $table->unsignedInteger('kuota')->nullable();
            $table->unsignedInteger('terpakai')->default(0);
            $table->timestamp('berlaku_dari');
            $table->timestamp('berlaku_sampai');
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['aktif', 'berlaku_sampai']);
        });

        Schema::create('voucher_pemakaian', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('voucher_id')->constrained('voucher')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('pesanan_id')->unique()->constrained('pesanan')->cascadeOnDelete();
            $table->bigInteger('nominal_diskon');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('pengumuman', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('judul', 160);
            $table->text('isi');
            $table->string('segmen', 40)->default('semua');
            $table->boolean('aktif')->default(true);
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['aktif', 'segmen']);
        });

        Schema::create('konten_statis', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('kunci', 60)->unique();
            $table->string('judul', 160);
            $table->longText('isi_markdown');
            $table->unsignedInteger('versi')->default(1);
            $table->boolean('aktif')->default(true);
            $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('perubahan_jadwal', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $table->foreignId('pengaju_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('jadwal_lama');
            $table->timestamp('jadwal_baru');
            $table->text('alasan');
            $table->string('status', 20)->default('menunggu');
            $table->timestamp('disetujui_pembeli_pada')->nullable();
            $table->timestamp('disetujui_penyedia_pada')->nullable();
            $table->timestamps();

            $table->index(['pesanan_id', 'status']);
        });

        Schema::table('pesanan', function (Blueprint $table): void {
            $table->boolean('ditandai_mencurigakan')->default(false);
            $table->text('alasan_mencurigakan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table): void {
            $table->dropColumn(['ditandai_mencurigakan', 'alasan_mencurigakan']);
        });

        Schema::dropIfExists('perubahan_jadwal');
        Schema::dropIfExists('konten_statis');
        Schema::dropIfExists('pengumuman');
        Schema::dropIfExists('voucher_pemakaian');
        Schema::dropIfExists('voucher');
    }
};
