<?php

declare(strict_types=1);

use App\Enums\AiConversationStatus;
use App\Models\AiConversation;
use App\Models\AiEscalation;
use App\Models\AiKnowledgeArticle;
use App\Models\AiMessage;

it('membuat tiket eskalasi berisi ringkasan dan transkrip', function (): void {
    $user = makeUser();
    makeArticle();

    $this->actingAs($user, 'sanctum');

    $chat = $this->postJson('/api/ai/chat', ['pesan' => 'Bagaimana cara memesan jasa?'])->json('data');

    $response = $this->postJson('/api/ai/escalate', [
        'conversation_id' => $chat['conversation_id'],
        'kategori' => 'pemesanan',
        'catatan' => 'Saya butuh bantuan admin.',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.status', 'BARU');

    $escalation = AiEscalation::query()->firstOrFail();

    expect($escalation->ringkasan)->toContain('Transkrip')
        ->and(AiConversation::query()->firstOrFail()->status)->toBe(AiConversationStatus::Dieskalasi);

    $firstId = $response->json('data.id');

    $this->postJson('/api/ai/escalate', [
        'conversation_id' => $chat['conversation_id'],
        'kategori' => 'pemesanan',
    ])->assertCreated()->assertJsonPath('data.id', $firstId);

    expect(AiEscalation::query()->count())->toBe(1);
});

it('menerima umpan balik membantu dan menolak umpan balik pengguna lain', function (): void {
    $user = makeUser();
    $other = makeUser();
    makeArticle();

    $this->actingAs($user, 'sanctum');
    $chat = $this->postJson('/api/ai/chat', ['pesan' => 'Bagaimana cara memesan jasa?'])->json('data');
    $messageId = $chat['pesan']['id'];

    $this->postJson('/api/ai/feedback', [
        'message_id' => $messageId,
        'nilai' => 'membantu',
        'komentar' => 'Jelas.',
    ])->assertOk();

    $this->actingAs($other, 'sanctum');
    $this->postJson('/api/ai/feedback', [
        'message_id' => $messageId,
        'nilai' => 'tidak_membantu',
    ])->assertStatus(403);
});

it('menampilkan hanya percakapan milik pengguna', function (): void {
    $user = makeUser();
    $other = makeUser();
    makeArticle();

    $this->actingAs($user, 'sanctum');
    $this->postJson('/api/ai/chat', ['pesan' => 'Bagaimana cara memesan jasa?'])->assertOk();

    $this->actingAs($other, 'sanctum');
    $this->getJson('/api/ai/conversations')->assertOk()->assertJsonCount(0, 'data');
});

it('mengelola artikel: buat draf, terbitkan, dan ubah menjadi draf baru', function (): void {
    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $id = $this->postJson('/api/admin/ai/articles', [
        'judul' => 'Cara Membatalkan Pesanan',
        'kategori' => 'pembatalan',
        'isi_markdown' => 'Pembatalan lebih dari 24 jam mengembalikan dana penuh.',
    ])->assertCreated()->assertJsonPath('data.status', 'draf')->json('data.id');

    $this->postJson('/api/admin/ai/articles/'.$id.'/publish')->assertOk()->assertJsonPath('data.status', 'terbit');

    $this->patchJson('/api/admin/ai/articles/'.$id, [
        'judul' => 'Cara Membatalkan Pesanan (Revisi)',
        'kategori' => 'pembatalan',
        'isi_markdown' => 'Perubahan aturan pembatalan yang perlu ditinjau ulang.',
    ])->assertOk()
        ->assertJsonPath('data.status', 'draf')
        ->assertJsonPath('data.versi', 2);

    expect(AiKnowledgeArticle::query()->where('public_id', $id)->firstOrFail()->versions()->count())->toBe(2);
});

it('menampilkan antrean tinjauan dan menandai jawaban salah', function (): void {
    $admin = makeAdmin();
    $user = makeUser();

    $conversation = AiConversation::create([
        'user_id' => $user->id,
        'kanal' => 'web',
        'status' => AiConversationStatus::Aktif,
        'mulai_pada' => now(),
        'terakhir_pada' => now(),
    ]);

    $message = AiMessage::create([
        'conversation_id' => $conversation->id,
        'peran' => 'assistant',
        'isi' => 'Jawaban diragukan.',
        'skor_keyakinan' => 0.2,
        'guardrail_flag' => 'keyakinan_rendah',
        'dibuat_pada' => now(),
    ]);

    $this->actingAs($admin, 'sanctum');

    $this->getJson('/api/admin/ai/review?guardrail=1&keyakinan_rendah=1')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->postJson('/api/admin/ai/messages/'.$message->public_id.'/flag', ['salah' => true])
        ->assertOk()
        ->assertJsonPath('data.ditandai_salah', true);
});

it('menampilkan metrik dan mengelola eskalasi', function (): void {
    $admin = makeAdmin();
    $user = makeUser();
    makeArticle();

    $this->actingAs($user, 'sanctum');
    $chat = $this->postJson('/api/ai/chat', ['pesan' => 'Bagaimana cara memesan jasa?'])->json('data');
    $escalationId = $this->postJson('/api/ai/escalate', [
        'conversation_id' => $chat['conversation_id'],
        'kategori' => 'pemesanan',
    ])->json('data.id');

    $this->actingAs($admin, 'sanctum');

    $this->getJson('/api/admin/ai/escalations')->assertOk()->assertJsonCount(1, 'data');

    $this->postJson('/api/admin/ai/escalations/'.$escalationId.'/status', [
        'status' => 'DIPROSES',
    ])->assertOk()->assertJsonPath('data.status', 'DIPROSES');

    $this->getJson('/api/admin/ai/metrics')
        ->assertOk()
        ->assertJsonStructure(['data' => ['sesi_hari_ini', 'eskalasi_hari_ini', 'rata_rata_latency_ms', 'total_token', 'total_biaya_idr']]);
});

it('menutup percakapan eskalasi tidak dapat dilanjutkan', function (): void {
    $user = makeUser();
    makeArticle();

    $this->actingAs($user, 'sanctum');
    $chat = $this->postJson('/api/ai/chat', ['pesan' => 'Bagaimana cara memesan jasa?'])->json('data');

    $this->postJson('/api/ai/escalate', [
        'conversation_id' => $chat['conversation_id'],
        'kategori' => 'pemesanan',
    ])->assertCreated();

    $this->postJson('/api/ai/chat', [
        'pesan' => 'Halo lagi',
        'conversation_id' => $chat['conversation_id'],
    ])->assertStatus(422);
});
