<?php

declare(strict_types=1);

use App\Enums\ConversationStatus;
use App\Jobs\CloseStaleConversations;
use App\Models\Pelanggaran;
use App\Models\Percakapan;
use App\Models\Pesanan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('mengirim pesan dan menandai belum dibaca bagi penerima', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);

    $this->actingAs($user, 'sanctum');
    $this->postJson('/api/orders/'.$pesanan->public_id.'/messages', [
        'isi' => 'Halo, kapan bisa mulai dikerjakan?',
    ])->assertCreated()
        ->assertJsonPath('data.peringatan', null);

    $this->actingAs($provider, 'sanctum');

    $this->getJson('/api/orders/'.$pesanan->public_id.'/conversation')
        ->assertOk()
        ->assertJsonPath('data.belum_dibaca', 1);

    $this->getJson('/api/orders/'.$pesanan->public_id.'/messages')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson('/api/orders/'.$pesanan->public_id.'/conversation')
        ->assertJsonPath('data.belum_dibaca', 0);
});

it('mengirim gambar pada percakapan', function (): void {
    Storage::fake('local');
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/orders/'.$pesanan->public_id.'/messages', [
        'lampiran' => UploadedFile::fake()->image('referensi.jpg'),
    ])->assertCreated()
        ->assertJsonPath('data.pesan.lampiran_url', fn ($url) => $url !== null);
});

it('mendeteksi nomor telepon dan mencatat pelanggaran', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);

    $this->actingAs($user, 'sanctum');

    $response = $this->postJson('/api/orders/'.$pesanan->public_id.'/messages', [
        'isi' => 'Hubungi saya di 081234567890 ya',
    ])->assertCreated();

    expect($response->json('data.peringatan'))->not->toBeNull()
        ->and(Pelanggaran::query()->where('user_id', $user->id)->count())->toBe(1)
        ->and(Pelanggaran::query()->firstOrFail()->sumber)->toBe('chat');
});

it('mendeteksi ajakan transaksi di luar platform sebagai pelanggaran sedang', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/orders/'.$pesanan->public_id.'/messages', [
        'isi' => 'Mending transfer langsung ke rekening saya saja biar lebih murah.',
    ])->assertCreated();

    expect(Pelanggaran::query()->firstOrFail()->tingkat->value)->toBe('sedang');
});

it('menutup percakapan tujuh hari setelah pesanan ditutup', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = completePaidOrder($user, $provider, $jasa);

    $this->actingAs($user, 'sanctum');
    $this->postJson('/api/orders/'.$pesanan->public_id.'/messages', ['isi' => 'Terima kasih.'])->assertCreated();

    Pesanan::query()->whereKey($pesanan->id)->update(['ditutup_pada' => now()->subDays(8)]);

    app(CloseStaleConversations::class)->handle();

    expect(Percakapan::query()->firstOrFail()->status)->toBe(ConversationStatus::Ditutup);

    $this->postJson('/api/orders/'.$pesanan->public_id.'/messages', ['isi' => 'Halo?'])
        ->assertStatus(422)
        ->assertJsonPath('code', 'CONVERSATION_CLOSED');
});

it('menolak pesan kosong', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/orders/'.$pesanan->public_id.'/messages', [])
        ->assertStatus(422);
});

it('menolak pengguna lain membaca percakapan', function (): void {
    $user = makeUser();
    $other = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);

    $this->actingAs($other, 'sanctum');

    $this->getJson('/api/orders/'.$pesanan->public_id.'/messages')->assertStatus(403);
    $this->postJson('/api/orders/'.$pesanan->public_id.'/messages', ['isi' => 'Menyusup'])->assertStatus(403);
});
