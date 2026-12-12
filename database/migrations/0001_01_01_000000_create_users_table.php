<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('nama', 120);
            $table->string('email', 190)->unique();
            $table->text('no_whatsapp')->nullable();
            $table->string('no_whatsapp_hash', 64)->nullable();
            $table->string('password_hash');
            $table->string('role_aktif', 20)->default('user');
            $table->string('status', 20)->default('aktif');
            $table->boolean('punya_peran_penyedia')->default(false);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('foto')->nullable();
            $table->string('bio', 500)->nullable();
            $table->timestamp('terakhir_aktif_pada')->nullable();
            $table->timestamp('dihapus_pada')->nullable();
            $table->timestamp('anonimisasi_pada')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index('role_aktif');
            $table->index('status');
            $table->index('dihapus_pada');
            $table->index('no_whatsapp_hash');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
