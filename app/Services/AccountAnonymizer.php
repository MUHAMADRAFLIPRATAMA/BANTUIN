<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Hapus akun = anonimisasi; riwayat transaksi tetap tersimpan anonim (FR-A08).
 */
final class AccountAnonymizer
{
    public function __construct(
        private readonly TokenService $tokens,
        private readonly AuditLogger $audit,
    ) {}

    public function anonymize(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $before = [
                'nama' => $user->nama,
                'email' => $user->email,
                'status' => $user->status->value,
            ];

            $this->tokens->revokeAllForUser($user);

            $user->forceFill([
                'nama' => 'Pengguna Dihapus',
                'email' => 'dihapus-'.$user->id.'-'.Str::lower(Str::random(6)).'@anon.kampusjasa.invalid',
                'no_whatsapp' => null,
                'no_whatsapp_hash' => null,
                'bio' => null,
                'foto' => null,
                'google_id' => null,
                'avatar' => null,
                'email_verified_at' => null,
                'email_kampus' => false,
                'email_kampus_domain' => null,
                'remember_token' => null,
                'password_hash' => Str::random(64),
                'status' => UserStatus::Nonaktif,
                'dihapus_pada' => now(),
                'anonimisasi_pada' => now(),
            ])->save();

            $providerProfile = $user->penyediaProfil;

            if ($providerProfile !== null) {
                $providerProfile->forceFill([
                    'nama_tampilan' => 'Penyedia Dihapus',
                    'bio' => null,
                    'foto' => null,
                ])->save();
            }

            $this->audit->log(
                aksi: 'akun.anonimisasi',
                entitas: 'users',
                entitasId: $user->id,
                before: $before,
                after: ['status' => UserStatus::Nonaktif->value, 'anonimisasi_pada' => now()->toIso8601String()],
                actor: $user,
            );
        });
    }
}
