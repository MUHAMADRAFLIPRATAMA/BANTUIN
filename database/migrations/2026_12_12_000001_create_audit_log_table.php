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
        Schema::create('audit_log', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('aktor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 100);
            $table->string('entitas', 100);
            $table->string('entitas_id', 64)->nullable();
            $table->jsonb('data_sebelum')->nullable();
            $table->jsonb('data_sesudah')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entitas', 'entitas_id']);
            $table->index(['aktor_id', 'created_at']);
            $table->index('created_at');
        });

        if (DB::getDriverName() === 'pgsql') {
            // Append-only di level basis data (FR-K12, NFR-25).
            DB::statement('CREATE RULE audit_log_no_update AS ON UPDATE TO audit_log DO INSTEAD NOTHING');
            DB::statement('CREATE RULE audit_log_no_delete AS ON DELETE TO audit_log DO INSTEAD NOTHING');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP RULE IF EXISTS audit_log_no_update ON audit_log');
            DB::statement('DROP RULE IF EXISTS audit_log_no_delete ON audit_log');
        }

        Schema::dropIfExists('audit_log');
    }
};
