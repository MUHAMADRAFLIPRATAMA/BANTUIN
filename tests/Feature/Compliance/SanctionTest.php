<?php

declare(strict_types=1);

use App\Enums\AppealStatus;
use App\Enums\SanctionLevel;
use App\Enums\UserStatus;
use App\Jobs\ExpireSanctions;
use App\Models\Banding;
use App\Models\Pelanggaran;
use App\Models\RiwayatStatusAkun;
use App\Models\Sanksi;
use App\Services\SanctionService;

it('menerima laporan pelanggaran dari pengguna', function (): void {
    $reporter = makeUser();
    $terlapor = makeUser();

    $this->actingAs($reporter, 'sanctum');

    $this->postJson('/api/reports', [
        'terlapor_id' => $terlapor->public_id,
        'kategori' => 'transaksi_luar_platform',
        'uraian' => 'Pengguna mengajak saya membayar di luar platform melalui chat.',
    ])->assertCreated()
        ->assertJsonPath('data.status', 'menunggu');

    expect(Pelanggaran::query()->where('user_id', $terlapor->id)->count())->toBe(1);
});

it('menjatuhkan peringatan saat pelanggaran ringan terbukti', function (): void {
    $target = makeUser();
    $pelanggaran = Pelanggaran::create([
        'user_id' => $target->id,
        'jenis' => 'keterlambatan',
        'tingkat' => 'ringan',
        'sumber' => 'laporan',
        'status' => 'menunggu',
    ]);

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/violations/'.$pelanggaran->public_id.'/review', [
        'terbukti' => true,
        'catatan' => 'Terbukti terlambat tanpa pemberitahuan.',
    ])->assertOk();

    $sanksi = Sanksi::query()->where('user_id', $target->id)->firstOrFail();

    expect($sanksi->tingkat)->toBe(SanctionLevel::Peringatan);
});

it('menaikkan tiga pelanggaran ringan menjadi pembatasan', function (): void {
    $target = makeUser();

    foreach (range(1, 3) as $i) {
        Pelanggaran::create([
            'user_id' => $target->id,
            'jenis' => 'kontak_pribadi',
            'tingkat' => 'ringan',
            'sumber' => 'chat',
            'status' => $i === 1 ? 'menunggu' : 'tercatat',
        ]);
    }

    $pelanggaran = Pelanggaran::query()->where('user_id', $target->id)->where('status', 'menunggu')->firstOrFail();

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/violations/'.$pelanggaran->public_id.'/review', [
        'terbukti' => true,
        'catatan' => 'Pelanggaran ringan berulang dalam 90 hari.',
    ])->assertOk();

    expect(Sanksi::query()->where('user_id', $target->id)->firstOrFail()->tingkat)->toBe(SanctionLevel::Pembatasan);
});

it('menangguhkan akun dan memblokir transaksi baru', function (): void {
    $target = makeUser();
    $pelanggaran = Pelanggaran::create([
        'user_id' => $target->id,
        'jenis' => 'transaksi_luar_platform',
        'tingkat' => 'sedang',
        'sumber' => 'chat',
        'status' => 'menunggu',
    ]);

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/violations/'.$pelanggaran->public_id.'/review', [
        'terbukti' => true,
        'catatan' => 'Ajakan transaksi di luar platform terbukti.',
        'sanksi_tingkat' => 'penangguhan',
    ])->assertOk();

    expect($target->fresh()->status)->toBe(UserStatus::Ditangguhkan);
});

it('memproses banding oleh admin berbeda', function (): void {
    $target = makeUser();
    $admin = makeAdmin();
    $otherAdmin = makeAdmin();

    $this->actingAs($admin, 'sanctum');
    $sanksiId = $this->postJson('/api/admin/users/'.$target->public_id.'/sanctions', [
        'tingkat' => 'penangguhan',
        'alasan' => 'Pelanggaran sedang terbukti.',
        'sampai' => now()->addDays(30)->toIso8601String(),
    ])->json('data.id');

    $this->actingAs($target, 'sanctum');
    $bandingId = $this->postJson('/api/appeals', [
        'sanksi_id' => $sanksiId,
        'alasan' => 'Saya keberatan, mohon ditinjau kembali.',
    ])->assertCreated()->json('data.id');

    $this->actingAs($admin, 'sanctum');
    $this->postJson('/api/admin/appeals/'.$bandingId.'/decide', [
        'diterima' => true,
        'catatan' => 'Percobaan memutus banding sendiri.',
    ])->assertStatus(403);

    $this->actingAs($otherAdmin, 'sanctum');
    $this->postJson('/api/admin/appeals/'.$bandingId.'/decide', [
        'diterima' => true,
        'catatan' => 'Banding diterima setelah pemeriksaan ulang.',
    ])->assertOk();

    $banding = Banding::query()->where('public_id', $bandingId)->firstOrFail();
    $sanksi = Sanksi::query()->where('public_id', $sanksiId)->firstOrFail();

    expect($banding->status)->toBe('diputus')
        ->and($banding->keputusan)->toBe('diterima')
        ->and($sanksi->banding_status)->toBe(AppealStatus::Diterima)
        ->and($target->fresh()->status)->toBe(UserStatus::Aktif);
});

it('menolak banding setelah tujuh hari', function (): void {
    $target = makeUser();
    $admin = makeAdmin();

    $sanksi = Sanksi::create([
        'user_id' => $target->id,
        'tingkat' => SanctionLevel::Penangguhan,
        'mulai' => now()->subDays(8),
        'selesai' => now()->addDays(20),
        'alasan' => 'Sanksi lama.',
        'dijatuhkan_oleh' => $admin->id,
        'banding_status' => AppealStatus::TidakAda,
    ]);

    $this->actingAs($target, 'sanctum');

    $this->postJson('/api/appeals', [
        'sanksi_id' => $sanksi->public_id,
        'alasan' => 'Saya baru mengetahui sanksi ini.',
    ])->assertStatus(422)
        ->assertJsonPath('code', 'APPEAL_WINDOW_EXPIRED');
});

it('memblokir pembuatan pesanan saat pembatasan aktif', function (): void {
    $user = makeUser();
    acceptTerms($user);
    $provider = makeProvider();
    $jasa = makeService($provider);

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/users/'.$user->public_id.'/sanctions', [
        'tingkat' => 'pembatasan',
        'alasan' => 'Pelanggaran ringan berulang.',
        'sampai' => now()->addDays(14)->toIso8601String(),
    ])->assertCreated();

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/orders', [
        'jasa_id' => $jasa->public_id,
        'jadwal_mulai' => now()->addDay()->toIso8601String(),
        'titik_temu_id' => $jasa->area()->firstOrFail()->titikTemu->public_id,
    ])->assertStatus(403)
        ->assertJsonPath('code', 'ACCOUNT_RESTRICTED');
});

it('memulihkan akun saat masa sanksi berakhir', function (): void {
    $target = makeUser();
    $admin = makeAdmin();

    RiwayatStatusAkun::create([
        'user_id' => $target->id,
        'status_lama' => 'aktif',
        'status_baru' => 'ditangguhkan',
        'alasan' => 'Sanksi.',
        'admin_id' => $admin->id,
    ]);

    $target->forceFill(['status' => UserStatus::Ditangguhkan])->save();

    Sanksi::create([
        'user_id' => $target->id,
        'tingkat' => SanctionLevel::Penangguhan,
        'mulai' => now()->subDays(30),
        'selesai' => now()->subDay(),
        'alasan' => 'Masa sanksi habis.',
        'dijatuhkan_oleh' => $admin->id,
        'banding_status' => AppealStatus::TidakAda,
    ]);

    app(ExpireSanctions::class)->handle(app(SanctionService::class));

    expect($target->fresh()->status)->toBe(UserStatus::Aktif);
});
