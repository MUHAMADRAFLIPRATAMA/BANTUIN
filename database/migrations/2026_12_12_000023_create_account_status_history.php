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
        Schema::create('riwayat_status_akun', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status_lama', 20);
            $table->string('status_baru', 20);
            $table->text('alasan')->nullable();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sampai_pada')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE RULE riwayat_status_akun_no_update AS ON UPDATE TO riwayat_status_akun DO INSTEAD NOTHING');
            DB::statement('CREATE RULE riwayat_status_akun_no_delete AS ON DELETE TO riwayat_status_akun DO INSTEAD NOTHING');
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('email_kampus')->default(false)->after('email_verified_at');
            $table->string('email_kampus_domain', 120)->nullable()->after('email_kampus');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['email_kampus', 'email_kampus_domain']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP RULE IF EXISTS riwayat_status_akun_no_update ON riwayat_status_akun');
            DB::statement('DROP RULE IF EXISTS riwayat_status_akun_no_delete ON riwayat_status_akun');
        }

        Schema::dropIfExists('riwayat_status_akun');
    }
};
