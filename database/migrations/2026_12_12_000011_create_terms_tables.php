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
        Schema::create('terms_version', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('nomor_versi', 30)->unique();
            $table->timestamp('berlaku_dari');
            $table->text('ringkasan_perubahan')->nullable();
            $table->longText('isi_markdown');
            $table->foreignId('diterbitkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('berlaku_dari');
        });

        Schema::create('terms_acceptance', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('terms_version_id')->constrained('terms_version')->restrictOnDelete();
            $table->string('konteks', 30);
            $table->timestamp('diterima_pada');
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'terms_version_id', 'konteks']);
            $table->index(['user_id', 'diterima_pada']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE RULE terms_acceptance_no_update AS ON UPDATE TO terms_acceptance DO INSTEAD NOTHING');
            DB::statement('CREATE RULE terms_acceptance_no_delete AS ON DELETE TO terms_acceptance DO INSTEAD NOTHING');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP RULE IF EXISTS terms_acceptance_no_update ON terms_acceptance');
            DB::statement('DROP RULE IF EXISTS terms_acceptance_no_delete ON terms_acceptance');
        }

        Schema::dropIfExists('terms_acceptance');
        Schema::dropIfExists('terms_version');
    }
};
