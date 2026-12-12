<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('nama', 80)->unique();
            $table->string('slug', 100)->unique();
            $table->string('ikon', 120)->nullable();
            $table->integer('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['aktif', 'urutan']);
        });

        Schema::create('zona_layanan', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('nama', 120);
            $table->string('tipe', 40)->default('kampus');
            $table->decimal('pusat_lat', 10, 7);
            $table->decimal('pusat_lng', 10, 7);
            $table->unsignedInteger('radius_m')->default(3000);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index('aktif');
        });

        Schema::create('titik_temu', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('zona_id')->constrained('zona_layanan')->cascadeOnDelete();
            $table->string('nama', 120);
            $table->string('alamat', 255)->nullable();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['zona_id', 'aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('titik_temu');
        Schema::dropIfExists('zona_layanan');
        Schema::dropIfExists('kategori');
    }
};
