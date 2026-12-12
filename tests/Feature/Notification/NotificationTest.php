<?php

declare(strict_types=1);

use App\Mail\NotificationMail;
use App\Models\Notifikasi;
use Illuminate\Support\Facades\Mail;

it('membuat notifikasi saat status pesanan berubah', function (): void {
    Mail::fake();
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);

    expect(Notifikasi::query()->where('user_id', $user->id)->count())->toBeGreaterThan(0)
        ->and(Notifikasi::query()->where('user_id', $provider->id)->count())->toBeGreaterThan(0);

    Mail::assertQueued(NotificationMail::class);
});

it('menghitung, membaca satu, dan membaca semua notifikasi', function (): void {
    $user = makeUser();

    Notifikasi::create([
        'user_id' => $user->id,
        'tipe' => 'pesanan_status',
        'judul' => 'Satu',
        'isi' => 'Isi satu',
    ]);
    Notifikasi::create([
        'user_id' => $user->id,
        'tipe' => 'pesanan_status',
        'judul' => 'Dua',
        'isi' => 'Isi dua',
    ]);

    $this->actingAs($user, 'sanctum');

    $this->getJson('/api/notifications/unread-count')->assertOk()->assertJsonPath('data.belum_dibaca', 2);

    $id = $this->getJson('/api/notifications')->json('data.0.id');

    $this->postJson('/api/notifications/'.$id.'/read')->assertOk();

    $this->getJson('/api/notifications/unread-count')->assertJsonPath('data.belum_dibaca', 1);

    $this->postJson('/api/notifications/read-all')->assertOk();

    $this->getJson('/api/notifications/unread-count')->assertJsonPath('data.belum_dibaca', 0);
});

it('menghormati preferensi notifikasi per kanal', function (): void {
    Mail::fake();
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);

    $this->actingAs($user, 'sanctum');

    $this->putJson('/api/notification-preferences', [
        'kanal' => 'in_app',
        'tipe' => 'pesanan_status',
        'aktif' => false,
    ])->assertOk();

    $before = Notifikasi::query()->where('user_id', $user->id)->where('tipe', 'pesanan_status')->count();

    $pesanan = makePaidOrder($user, $jasa);

    $after = Notifikasi::query()->where('user_id', $user->id)->where('tipe', 'pesanan_status')->count();

    expect($after)->toBe($before);
});

it('tidak menampilkan notifikasi milik pengguna lain', function (): void {
    $owner = makeUser();
    $other = makeUser();

    $notifikasi = Notifikasi::create([
        'user_id' => $owner->id,
        'tipe' => 'pesanan_status',
        'judul' => 'Pribadi',
        'isi' => 'Hanya untuk owner',
    ]);

    $this->actingAs($other, 'sanctum');

    $this->getJson('/api/notifications')->assertOk()->assertJsonCount(0, 'data');
    $this->postJson('/api/notifications/'.$notifikasi->public_id.'/read')->assertStatus(404);
});
