<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jasa_opsi', function (Blueprint $table): void {
            $table->index('jasa_id', 'idx_jasa_opsi_jasa_id');
        });

        Schema::table('permintaan_foto', function (Blueprint $table): void {
            $table->index('permintaan_id', 'idx_permintaan_foto_permintaan_id');
        });

        Schema::table('penawaran', function (Blueprint $table): void {
            $table->index('penyedia_id', 'idx_penawaran_penyedia_id');
        });

        Schema::table('pesanan', function (Blueprint $table): void {
            $table->index('jasa_id', 'idx_pesanan_jasa_id');
        });

        Schema::table('pesanan_opsi', function (Blueprint $table): void {
            $table->index('pesanan_id', 'idx_pesanan_opsi_pesanan_id');
        });

        Schema::table('pesanan_foto', function (Blueprint $table): void {
            $table->index('pesanan_id', 'idx_pesanan_foto_pesanan_id');
        });

        Schema::table('sengketa', function (Blueprint $table): void {
            $table->index('pengaju_id', 'idx_sengketa_pengaju_id');
        });

        Schema::table('banding', function (Blueprint $table): void {
            $table->index('user_id', 'idx_banding_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('banding', function (Blueprint $table): void {
            $table->dropIndex('idx_banding_user_id');
        });

        Schema::table('sengketa', function (Blueprint $table): void {
            $table->dropIndex('idx_sengketa_pengaju_id');
        });

        Schema::table('pesanan_foto', function (Blueprint $table): void {
            $table->dropIndex('idx_pesanan_foto_pesanan_id');
        });

        Schema::table('pesanan_opsi', function (Blueprint $table): void {
            $table->dropIndex('idx_pesanan_opsi_pesanan_id');
        });

        Schema::table('pesanan', function (Blueprint $table): void {
            $table->dropIndex('idx_pesanan_jasa_id');
        });

        Schema::table('penawaran', function (Blueprint $table): void {
            $table->dropIndex('idx_penawaran_penyedia_id');
        });

        Schema::table('permintaan_foto', function (Blueprint $table): void {
            $table->dropIndex('idx_permintaan_foto_permintaan_id');
        });

        Schema::table('jasa_opsi', function (Blueprint $table): void {
            $table->dropIndex('idx_jasa_opsi_jasa_id');
        });
    }
};
