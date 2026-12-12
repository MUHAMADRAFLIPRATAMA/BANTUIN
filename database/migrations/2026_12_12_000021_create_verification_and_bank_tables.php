<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verifikasi', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('foto_ktm');
            $table->text('foto_selfie');
            $table->string('status', 20)->default('menunggu');
            $table->text('catatan_admin')->nullable();
            $table->foreignId('diperiksa_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diperiksa_pada')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('status');
        });

        Schema::create('rekening_penyedia', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('penyedia_id')->constrained('users')->cascadeOnDelete();
            $table->string('bank', 60);
            $table->text('nomor');
            $table->string('nomor_hash', 64);
            $table->string('nama_pemilik', 120);
            $table->string('status_cocok', 25)->default('belum');
            $table->boolean('dikonfirmasi_admin')->default(false);
            $table->timestamp('dikonfirmasi_pada')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan_admin')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['penyedia_id', 'nomor_hash']);
            $table->index(['penyedia_id', 'aktif']);
            $table->index('status_cocok');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekening_penyedia');
        Schema::dropIfExists('verifikasi');
    }
};
