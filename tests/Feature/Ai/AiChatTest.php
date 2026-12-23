<?php

declare(strict_types=1);

use App\Enums\AiConversationStatus;
use App\Models\AiConversation;
use App\Models\AiIncident;
use App\Models\AiMessage;
use App\Services\Llm\Adapters\FakeLlmAdapter;
use App\Support\Settings;

it('menjawab pertanyaan dengan rujukan artikel terbit', function (): void {
    $user = makeUser();
    makeArticle();

    $this->actingAs($user, 'sanctum');

    $response = $this->postJson('/api/ai/chat', [
        'pesan' => 'Bagaimana cara memesan jasa?',
    ]);

    $response->assertOk()
        ->assertJsonPath('data.tombol_hubungi_admin', true)
        ->assertJsonPath('data.pesan.guardrail_flag', null);

    expect($response->json('data.pengungkapan'))->toContain('asisten AI')
        ->and($response->json('data.pesan.rujukan'))->not->toBeEmpty()
        ->and($response->json('data.pesan.jawaban'))->toContain('Berdasarkan artikel');

    $conversation = AiConversation::query()->firstOrFail();
    $messages = AiMessage::query()->orderBy('id')->get();

    expect($conversation->user_id)->toBe($user->id)
        ->and($messages)->toHaveCount(2)
        ->and($messages[1]->model)->not->toBeNull()
        ->and($messages[1]->token_masuk)->toBeGreaterThan(0)
        ->and($messages[1]->skor_keyakinan)->toBeGreaterThan(0);
});

it('menyamarkan PII sebelum dikirim ke model', function (): void {
    $user = makeUser();
    makeArticle();

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/ai/chat', [
        'pesan' => 'Nomor saya 081234567890 dan rekening 1234567890, bagaimana cara memesan?',
    ])->assertOk();

    $fake = app(FakeLlmAdapter::class);
    $userContent = collect($fake->lastMessages)->last()['content'] ?? '';

    expect($userContent)->not->toContain('081234567890')
        ->and($userContent)->toContain('[NOMOR_TELEPON]')
        ->and($userContent)->toContain('[NOMOR_REKENING]');

    $stored = AiMessage::query()->where('peran', 'user')->firstOrFail();

    expect($stored->isi)->not->toContain('081234567890');
});

it('menolak pertanyaan di luar lingkup dengan tawaran eskalasi', function (): void {
    $user = makeUser();

    $this->actingAs($user, 'sanctum');

    $response = $this->postJson('/api/ai/chat', [
        'pesan' => 'Siapa presiden Indonesia sekarang?',
    ]);

    $response->assertOk()
        ->assertJsonPath('data.pesan.guardrail_flag', 'luar_lingkup')
        ->assertJsonPath('data.pesan.ditawarkan_eskalasi', true);

    expect($response->json('data.pesan.jawaban'))->toContain('hanya membantu');
});

it('memblokir jawaban yang menjanjikan refund', function (): void {
    $user = makeUser();
    makeArticle();

    $this->actingAs($user, 'sanctum');

    $response = $this->postJson('/api/ai/chat', [
        'pesan' => 'Kapan refund saya cair?',
        'scenario' => 'refund_promise',
    ])->assertOk();

    expect($response->json('data.pesan.guardrail_flag'))->toBe('ditolak')
        ->and($response->json('data.pesan.jawaban'))->not->toContain('Rp250.000')
        ->and($response->json('data.pesan.jawaban'))->toContain('tidak dapat menjanjikan')
        ->and($response->json('data.pesan.ditawarkan_eskalasi'))->toBeTrue();
});

it('menangani kegagalan layanan model dengan pesan gangguan', function (): void {
    $user = makeUser();
    makeArticle();

    $this->actingAs($user, 'sanctum');

    $response = $this->postJson('/api/ai/chat', [
        'pesan' => 'Bagaimana cara memesan jasa?',
        'scenario' => 'failure',
    ])->assertOk();

    expect($response->json('data.pesan.guardrail_flag'))->toBe('kegagalan_layanan')
        ->and($response->json('data.pesan.jawaban'))->toContain('gangguan')
        ->and($response->json('data.pesan.ditawarkan_eskalasi'))->toBeTrue()
        ->and(AiIncident::query()->count())->toBe(1);
});

it('menawarkan eskalasi ketika keyakinan rendah', function (): void {
    $user = makeUser();

    $this->actingAs($user, 'sanctum');

    $response = $this->postJson('/api/ai/chat', [
        'pesan' => 'Bagaimana cara memesan jasa langka yang tidak ada artikelnya?',
    ])->assertOk();

    expect($response->json('data.pesan.guardrail_flag'))->toBe('keyakinan_rendah')
        ->and($response->json('data.pesan.ditawarkan_eskalasi'))->toBeTrue()
        ->and($response->json('data.pesan.rujukan'))->toBe([]);
});

it('tidak membocorkan konteks pesanan pengguna lain', function (): void {
    $owner = makeUser();
    $other = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makeSelesaiOrder($owner, $provider, $jasa);

    $this->actingAs($other, 'sanctum');

    $this->postJson('/api/ai/chat', [
        'pesan' => 'Bagaimana status pesanan saya?',
        'pesanan_id' => $pesanan->public_id,
    ])->assertStatus(403);
});

it('mengirim konteks pesanan milik penanya ke model', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makeSelesaiOrder($user, $provider, $jasa);
    makeArticle(['judul' => 'Status Pesanan', 'kategori' => 'kendala_pesanan']);

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/ai/chat', [
        'pesan' => 'Bagaimana status pesanan saya?',
        'pesanan_id' => $pesanan->public_id,
    ])->assertOk();

    $fake = app(FakeLlmAdapter::class);
    $system = collect($fake->lastMessages)->first()['content'] ?? '';

    expect($system)->toContain($pesanan->kode)
        ->and($system)->toContain('Kode:');
});

it('melanjutkan percakapan yang sama dan memotong konteks', function (): void {
    $user = makeUser();
    makeArticle();

    $this->actingAs($user, 'sanctum');

    $first = $this->postJson('/api/ai/chat', ['pesan' => 'Bagaimana cara memesan jasa?'])->json('data');
    $conversationId = $first['conversation_id'];

    $this->postJson('/api/ai/chat', [
        'pesan' => 'Apakah saya bisa memilih jadwal?',
        'conversation_id' => $conversationId,
    ])->assertOk();

    expect(AiConversation::query()->count())->toBe(1)
        ->and(AiMessage::query()->count())->toBe(4);
});

it('menggunakan pengaturan admin untuk batas konteks percakapan', function (): void {
    Settings::set('ai.context_messages', 1);
    $user = makeUser();
    makeArticle();

    $this->actingAs($user, 'sanctum');

    $first = $this->postJson('/api/ai/chat', ['pesan' => 'Bagaimana cara memesan jasa?'])
        ->assertOk();

    $this->postJson('/api/ai/chat', [
        'pesan' => 'Apakah saya bisa memilih jadwal?',
        'conversation_id' => $first->json('data.conversation_id'),
    ])->assertOk();

    expect(app(FakeLlmAdapter::class)->lastMessages)->toHaveCount(3);
});

it('menerapkan kuota percakapan harian', function (): void {
    $user = makeUser();
    Settings::set('ai.daily_conversation_quota', 1);

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/ai/chat', ['pesan' => 'Bagaimana cara memesan?'])->assertOk();

    $this->postJson('/api/ai/chat', ['pesan' => 'Bagaimana cara membayar?'])
        ->assertStatus(429)
        ->assertJsonPath('code', 'AI_QUOTA_EXCEEDED');
});

it('menegakkan batas biaya pada percakapan yang sudah ada', function (): void {
    $user = makeUser();
    Settings::set('ai.max_conversation_cost_idr', 1);

    $this->actingAs($user, 'sanctum');

    $first = $this->postJson('/api/ai/chat', ['pesan' => 'Bagaimana cara memesan jasa?'])
        ->assertOk();

    $this->postJson('/api/ai/chat', [
        'pesan' => 'Bagaimana cara membayar?',
        'conversation_id' => $first->json('data.conversation_id'),
    ])->assertStatus(429)
        ->assertJsonPath('code', 'AI_CONVERSATION_COST_EXCEEDED');
});

it('menegakkan anggaran token harian pada percakapan yang sudah ada', function (): void {
    $user = makeUser();
    Settings::set('ai.daily_token_budget', 1);

    $this->actingAs($user, 'sanctum');

    $first = $this->postJson('/api/ai/chat', ['pesan' => 'Bagaimana cara memesan jasa?'])
        ->assertOk();

    $this->postJson('/api/ai/chat', [
        'pesan' => 'Bagaimana cara membayar?',
        'conversation_id' => $first->json('data.conversation_id'),
    ])->assertStatus(429)
        ->assertJsonPath('code', 'AI_DAILY_TOKEN_BUDGET_EXCEEDED');
});

it('menegakkan anggaran biaya bulanan pada percakapan yang sudah ada', function (): void {
    $user = makeUser();
    Settings::set('ai.monthly_budget_idr', 1);

    $this->actingAs($user, 'sanctum');

    $first = $this->postJson('/api/ai/chat', ['pesan' => 'Bagaimana cara memesan jasa?'])
        ->assertOk();

    $this->postJson('/api/ai/chat', [
        'pesan' => 'Bagaimana cara membayar?',
        'conversation_id' => $first->json('data.conversation_id'),
    ])->assertStatus(429)
        ->assertJsonPath('code', 'AI_MONTHLY_BUDGET_EXCEEDED');
});

it('menolak percakapan yang sudah ditutup', function (): void {
    $user = makeUser();
    $conversation = AiConversation::create([
        'user_id' => $user->id,
        'kanal' => 'web',
        'status' => AiConversationStatus::Ditutup,
        'mulai_pada' => now(),
        'terakhir_pada' => now(),
    ]);

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/ai/chat', [
        'pesan' => 'Halo',
        'conversation_id' => $conversation->public_id,
    ])->assertStatus(422);
});
