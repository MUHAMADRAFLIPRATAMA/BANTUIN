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
        Schema::create('transaksi_pembayaran', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('pesanan_id')->constrained('pesanan')->restrictOnDelete();
            $table->string('vendor', 40);
            $table->string('referensi_gateway', 120)->unique();
            $table->string('idempotency_key', 120)->unique();
            $table->string('metode', 20);
            $table->bigInteger('nominal');
            $table->string('status', 20)->default('MENUNGGU');
            $table->timestamp('kedaluwarsa_pada')->nullable();
            $table->timestamp('dibayar_pada')->nullable();
            $table->bigInteger('biaya_mdr')->default(0);
            $table->text('payment_url')->nullable();
            $table->jsonb('raw_response')->nullable();
            $table->timestamps();

            $table->index(['pesanan_id', 'status']);
            $table->index(['status', 'kedaluwarsa_pada']);
            $table->index('dibayar_pada');
        });

        Schema::create('gateway_callback_log', function (Blueprint $table): void {
            $table->id();
            $table->string('vendor', 40);
            $table->string('referensi_gateway', 120)->nullable();
            $table->boolean('tanda_tangan_valid')->default(false);
            $table->jsonb('payload_mentah');
            $table->string('ip', 45)->nullable();
            $table->timestamp('diterima_pada');
            $table->timestamp('diproses_pada')->nullable();
            $table->string('hasil', 60)->nullable();
            $table->timestamps();

            $table->index(['vendor', 'referensi_gateway']);
            $table->index('tanda_tangan_valid');
        });

        Schema::create('escrow', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('pesanan_id')->unique()->constrained('pesanan')->restrictOnDelete();
            $table->foreignId('transaksi_id')->unique()->constrained('transaksi_pembayaran')->restrictOnDelete();
            $table->bigInteger('nominal_ditahan');
            $table->bigInteger('komisi')->default(0);
            $table->bigInteger('nominal_dilepas')->default(0);
            $table->string('status', 20)->default('DITAHAN');
            $table->timestamp('dilepas_pada')->nullable();
            $table->timestamp('dibekukan_pada')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('refund', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('pesanan_id')->constrained('pesanan')->restrictOnDelete();
            $table->foreignId('transaksi_id')->constrained('transaksi_pembayaran')->restrictOnDelete();
            $table->string('jenis', 20);
            $table->bigInteger('nominal');
            $table->text('alasan');
            $table->string('referensi_gateway', 120)->nullable();
            $table->string('status', 20)->default('DIMINTA');
            $table->foreignId('diputus_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diputus_pada')->nullable();
            $table->timestamps();

            $table->index(['pesanan_id', 'status']);
            $table->index('status');
        });

        Schema::create('saldo_penyedia', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('penyedia_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->bigInteger('saldo_tersedia')->default(0);
            $table->bigInteger('saldo_tertahan')->default(0);
            $table->bigInteger('saldo_diblokir')->default(0);
            $table->timestamps();
        });

        Schema::create('mutasi_saldo', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('penyedia_id')->constrained('users')->cascadeOnDelete();
            $table->string('tipe', 40);
            $table->bigInteger('nominal');
            $table->string('referensi_id', 64)->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['penyedia_id', 'created_at']);
            $table->index('tipe');
        });

        Schema::create('payout', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('penyedia_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('rekening_id')->constrained('rekening_penyedia')->restrictOnDelete();
            $table->bigInteger('nominal');
            $table->string('referensi_gateway', 120)->nullable();
            $table->string('status', 20)->default('MENUNGGU');
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diproses_pada')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['penyedia_id', 'status']);
            $table->index('status');
        });

        Schema::create('rekonsiliasi', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->date('tanggal');
            $table->string('vendor', 40);
            $table->bigInteger('total_gateway')->default(0);
            $table->bigInteger('total_internal')->default(0);
            $table->bigInteger('selisih')->default(0);
            $table->string('status', 20)->default('cocok');
            $table->foreignId('diselesaikan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['tanggal', 'vendor']);
        });

        Schema::create('rekonsiliasi_selisih', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rekonsiliasi_id')->constrained('rekonsiliasi')->cascadeOnDelete();
            $table->string('referensi_gateway', 120)->nullable();
            $table->bigInteger('nominal_gateway')->default(0);
            $table->bigInteger('nominal_internal')->default(0);
            $table->string('jenis', 40);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('gateway_insiden', function (Blueprint $table): void {
            $table->id();
            $table->string('vendor', 40);
            $table->string('tipe', 40);
            $table->text('pesan');
            $table->timestamp('terjadi_pada');
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamps();

            $table->index(['vendor', 'selesai_pada']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE saldo_penyedia ADD CONSTRAINT saldo_penyedia_non_negative CHECK (saldo_tersedia >= 0 AND saldo_tertahan >= 0 AND saldo_diblokir >= 0)');
            DB::statement('CREATE RULE mutasi_saldo_no_update AS ON UPDATE TO mutasi_saldo DO INSTEAD NOTHING');
            DB::statement('CREATE RULE mutasi_saldo_no_delete AS ON DELETE TO mutasi_saldo DO INSTEAD NOTHING');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP RULE IF EXISTS mutasi_saldo_no_update ON mutasi_saldo');
            DB::statement('DROP RULE IF EXISTS mutasi_saldo_no_delete ON mutasi_saldo');
        }

        Schema::dropIfExists('gateway_insiden');
        Schema::dropIfExists('rekonsiliasi_selisih');
        Schema::dropIfExists('rekonsiliasi');
        Schema::dropIfExists('payout');
        Schema::dropIfExists('mutasi_saldo');
        Schema::dropIfExists('saldo_penyedia');
        Schema::dropIfExists('refund');
        Schema::dropIfExists('escrow');
        Schema::dropIfExists('gateway_callback_log');
        Schema::dropIfExists('transaksi_pembayaran');
    }
};
