<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penyedia_profil', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nama_tampilan', 120);
            $table->string('bio', 500)->nullable();
            $table->string('foto')->nullable();
            $table->decimal('rating_rata', 3, 2)->default(0);
            $table->unsignedInteger('jumlah_selesai')->default(0);
            $table->unsignedInteger('jumlah_ulasan')->default(0);
            $table->unsignedSmallInteger('skor_keandalan')->default(100);
            $table->string('status_verifikasi', 20)->default('belum');
            $table->boolean('mode_libur')->default(false);
            $table->timestamps();

            $table->index('status_verifikasi');
            $table->index('rating_rata');
            $table->index('jumlah_selesai');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penyedia_profil');
    }
};
