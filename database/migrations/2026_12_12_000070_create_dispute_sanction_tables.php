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
        Schema::create('sengketa', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('pesanan_id')->unique()->constrained('pesanan')->restrictOnDelete();
            $table->foreignId('pengaju_id')->constrained('users')->restrictOnDelete();
            $table->string('alasan_kategori', 60);
            $table->text('kronologi');
            $table->string('status', 20)->default('DIAJUKAN');
            $table->string('keputusan', 30)->nullable();
            $table->bigInteger('nominal_refund')->nullable();
            $table->text('catatan_keputusan')->nullable();
            $table->foreignId('diputus_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diputus_pada')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('sengketa_bukti', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('sengketa_id')->constrained('sengketa')->cascadeOnDelete();
            $table->foreignId('pengunggah_id')->constrained('users')->restrictOnDelete();
            $table->string('path');
            $table->string('keterangan', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('sengketa_id');
        });

        Schema::create('sanksi', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('pelanggaran_id')->nullable()->constrained('pelanggaran')->nullOnDelete();
            $table->string('tingkat', 20);
            $table->timestamp('mulai');
            $table->timestamp('selesai')->nullable();
            $table->text('alasan');
            $table->foreignId('dijatuhkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('banding_status', 20)->default('tidak_ada');
            $table->timestamps();

            $table->index(['user_id', 'selesai']);
            $table->index('tingkat');
        });

        Schema::create('banding', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('sanksi_id')->constrained('sanksi')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('alasan');
            $table->string('status', 20)->default('diajukan');
            $table->foreignId('diputus_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('keputusan', 20)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('diajukan_pada');
            $table->timestamp('diputus_pada')->nullable();
            $table->timestamps();

            $table->index(['sanksi_id', 'status']);
        });

        Schema::table('pelanggaran', function (Blueprint $table): void {
            $table->foreignId('ditinjau_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditinjau_pada')->nullable();
            $table->text('catatan_admin')->nullable();
        });

        Schema::table('refund', function (Blueprint $table): void {
            $table->bigInteger('kekurangan')->default(0);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE RULE banding_no_delete AS ON DELETE TO banding DO INSTEAD NOTHING');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP RULE IF EXISTS banding_no_delete ON banding');
        }

        Schema::table('refund', function (Blueprint $table): void {
            $table->dropColumn('kekurangan');
        });

        Schema::table('pelanggaran', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('ditinjau_oleh');
            $table->dropColumn(['ditinjau_pada', 'catatan_admin']);
        });

        Schema::dropIfExists('banding');
        Schema::dropIfExists('sanksi');
        Schema::dropIfExists('sengketa_bukti');
        Schema::dropIfExists('sengketa');
    }
};
