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
        Schema::create('ai_prompt_version', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('nama', 80)->default('asisten');
            $table->unsignedInteger('versi');
            $table->longText('isi_prompt');
            $table->boolean('aktif')->default(false);
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dibuat_pada');
            $table->timestamps();

            $table->unique(['nama', 'versi']);
            $table->index('aktif');
        });

        Schema::create('ai_knowledge_article', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('judul', 180);
            $table->string('kategori', 60);
            $table->longText('isi_markdown');
            $table->unsignedInteger('versi')->default(1);
            $table->string('status', 20)->default('draf');
            $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ditinjau_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditinjau_pada')->nullable();
            $table->timestamp('diterbitkan_pada')->nullable();
            $table->timestamps();

            $table->index(['status', 'kategori']);
            $table->index('ditinjau_pada');
        });

        Schema::create('ai_article_version', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_id')->constrained('ai_knowledge_article')->cascadeOnDelete();
            $table->unsignedInteger('versi');
            $table->string('judul', 180);
            $table->longText('isi_markdown');
            $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('ai_conversation', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('pesanan_id')->nullable()->constrained('pesanan')->nullOnDelete();
            $table->string('kanal', 20)->default('web');
            $table->string('status', 20)->default('AKTIF');
            $table->foreignId('prompt_version_id')->nullable()->constrained('ai_prompt_version')->nullOnDelete();
            $table->timestamp('mulai_pada');
            $table->timestamp('terakhir_pada');
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('mulai_pada');
        });

        Schema::create('ai_message', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('conversation_id')->constrained('ai_conversation')->cascadeOnDelete();
            $table->string('peran', 20);
            $table->longText('isi');
            $table->string('intent', 40)->nullable();
            $table->jsonb('artikel_rujukan')->nullable();
            $table->decimal('skor_keyakinan', 4, 3)->nullable();
            $table->string('guardrail_flag', 30)->nullable();
            $table->string('model', 80)->nullable();
            $table->unsignedInteger('token_masuk')->default(0);
            $table->unsignedInteger('token_keluar')->default(0);
            $table->unsignedInteger('biaya_idr')->default(0);
            $table->unsignedInteger('latency_ms')->nullable();
            $table->boolean('ditandai_salah')->default(false);
            $table->timestamp('dibuat_pada');
            $table->timestamps();

            $table->index(['conversation_id', 'id']);
            $table->index('guardrail_flag');
            $table->index('ditandai_salah');
            $table->index('skor_keyakinan');
        });

        Schema::create('ai_escalation', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('conversation_id')->unique()->constrained('ai_conversation')->cascadeOnDelete();
            $table->string('kategori_masalah', 60);
            $table->text('ringkasan');
            $table->string('urgensi', 20)->default('sedang');
            $table->string('status', 20)->default('BARU');
            $table->foreignId('ditangani_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditutup_pada')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('ai_feedback', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('message_id')->constrained('ai_message')->cascadeOnDelete();
            $table->foreignId('penilai_id')->constrained('users')->cascadeOnDelete();
            $table->string('nilai', 20);
            $table->text('komentar')->nullable();
            $table->timestamps();

            $table->unique(['message_id', 'penilai_id']);
        });

        Schema::create('ai_topic_block', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('topik', 120);
            $table->boolean('aktif')->default(true);
            $table->text('alasan')->nullable();
            $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('aktif');
        });

        Schema::create('ai_incident', function (Blueprint $table): void {
            $table->id();
            $table->string('tipe', 40);
            $table->text('pesan');
            $table->foreignId('conversation_id')->nullable()->constrained('ai_conversation')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        if (DB::getDriverName() === 'pgsql') {
            try {
                DB::statement('CREATE INDEX ai_article_judul_trgm ON ai_knowledge_article USING gin (judul gin_trgm_ops)');
                DB::statement('CREATE INDEX ai_article_isi_trgm ON ai_knowledge_article USING gin (isi_markdown gin_trgm_ops)');
            } catch (Throwable) {
                // pg_trgm tidak tersedia; pencarian fallback memakai ILIKE.
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_incident');
        Schema::dropIfExists('ai_topic_block');
        Schema::dropIfExists('ai_feedback');
        Schema::dropIfExists('ai_escalation');
        Schema::dropIfExists('ai_message');
        Schema::dropIfExists('ai_conversation');
        Schema::dropIfExists('ai_article_version');
        Schema::dropIfExists('ai_knowledge_article');
        Schema::dropIfExists('ai_prompt_version');
    }
};
