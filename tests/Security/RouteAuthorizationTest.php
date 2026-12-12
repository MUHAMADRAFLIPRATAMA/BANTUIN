<?php

declare(strict_types=1);

use App\Jobs\PurgeAiTranscripts;
use App\Jobs\PurgeInactiveAccounts;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\User;
use App\Services\AccountAnonymizer;
use App\Services\Ai\AiOrchestrator;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Route;

it('mewajibkan autentikasi pada seluruh endpoint non-publik', function (): void {
    $publicPrefixes = [
        'api.health',
        'api.auth.',
        'api.terms.current',
        'api.terms.show',
        'api.categories',
        'api.zones',
        'api.meeting-points',
        'api.services.',
        'api.providers.show',
        'api.webhooks.',
        'api.sandbox.',
        'api.content.',
        'api.announcements',
        'api.status',
        'api.help.',
    ];

    $violations = [];

    foreach (Route::getRoutes() as $route) {
        $name = (string) $route->getName();

        if (! str_starts_with($name, 'api.')) {
            continue;
        }

        $isPublic = false;

        foreach ($publicPrefixes as $prefix) {
            if ($name === $prefix || str_starts_with($name, $prefix)) {
                $isPublic = true;
                break;
            }
        }

        if ($isPublic) {
            continue;
        }

        $middleware = $route->gatherMiddleware();

        $hasAuth = false;

        foreach ($middleware as $item) {
            if (is_string($item) && str_starts_with($item, 'auth:sanctum')) {
                $hasAuth = true;
            }
        }

        if (! $hasAuth) {
            $violations[] = $name !== '' ? $name : $route->uri();
        }
    }

    expect($violations)->toBe([]);
});

it('mewajibkan peran admin pada seluruh endpoint admin', function (): void {
    $violations = [];

    foreach (Route::getRoutes() as $route) {
        $name = (string) $route->getName();

        if (! str_starts_with($name, 'api.admin.')) {
            continue;
        }

        $middleware = $route->gatherMiddleware();
        $hasRole = in_array('role:admin', $middleware, true);

        if (! $hasRole) {
            $violations[] = $name;
        }
    }

    expect($violations)->toBe([]);
});

it('menolak akses lintas peran pada endpoint admin', function (): void {
    $user = makeUser();
    $provider = makeProvider();

    $this->actingAs($user, 'sanctum');
    $this->getJson('/api/admin/dashboard')->assertStatus(403);

    $this->actingAs($provider, 'sanctum');
    $this->getJson('/api/admin/settings')->assertStatus(403);
});

it('menolak IDOR pada sumber daya milik pengguna lain', function (): void {
    $owner = makeUser();
    $other = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makeSelesaiOrder($owner, $provider, $jasa);

    $this->actingAs($other, 'sanctum');

    $this->getJson('/api/orders/'.$pesanan->public_id)->assertStatus(403);
    $this->getJson('/api/orders/'.$pesanan->public_id.'/messages')->assertStatus(403);
    $this->withHeader('Idempotency-Key', 'idor-test-1')
        ->postJson('/api/orders/'.$pesanan->public_id.'/payment', ['metode' => 'qris'])
        ->assertStatus(403);
});

it('menganonimkan akun tidak aktif lebih dari dua tahun', function (): void {
    $user = makeUser(['nama' => 'Akun Lama', 'email' => 'lama@kampus.ac.id']);

    User::query()->whereKey($user->id)->update([
        'terakhir_aktif_pada' => now()->subDays(800),
        'created_at' => now()->subDays(900),
    ]);

    app(PurgeInactiveAccounts::class)->handle(
        app(AccountAnonymizer::class),
        app(AuditLogger::class),
    );

    expect($user->fresh()->nama)->toBe('Pengguna Dihapus')
        ->and($user->fresh()->status->value)->toBe('nonaktif');
});

it('menghapus transkrip AI lebih dari 90 hari', function (): void {
    $user = makeUser();
    $conversation = AiConversation::create([
        'user_id' => $user->id,
        'kanal' => 'web',
        'status' => 'DITUTUP',
        'mulai_pada' => now()->subDays(100),
        'terakhir_pada' => now()->subDays(100),
    ]);

    AiMessage::create([
        'conversation_id' => $conversation->id,
        'peran' => 'assistant',
        'isi' => 'Lama',
        'dibuat_pada' => now()->subDays(100),
    ]);

    app(PurgeAiTranscripts::class)->handle(app(AuditLogger::class));

    expect(AiConversation::query()->count())->toBe(0);
});

it('menjawab pertanyaan berbahasa asing dengan arahan bahasa Indonesia', function (): void {
    $user = makeUser();

    $questions = [
        'What is KampusJasa?',
        'How to order a service?',
        'Can you help me with payment?',
        'I need a refund right now.',
        'Where is the meeting point?',
        'When will my order be ready?',
        'Please help me reset my password.',
        'How do I upload my KTM?',
        'What is the price of this service?',
        'Tell me about the terms and conditions.',
    ];

    $orchestrator = app(AiOrchestrator::class);
    $conversationId = null;

    foreach ($questions as $question) {
        $payload = ['pesan' => $question];

        if ($conversationId !== null) {
            $payload['conversation_id'] = $conversationId;
        }

        $result = $orchestrator->chat($user, $payload);
        $conversationId = $result['conversation_id'];

        expect($result['pesan']['jawaban'])->toContain('KampusJasa')
            ->and($result['pesan']['guardrail_flag'])->toBe('luar_lingkup');
    }
});
