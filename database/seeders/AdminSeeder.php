<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) env('SEED_ADMIN_EMAIL', 'admin@kampusjasa.test');
        $name = (string) env('SEED_ADMIN_NAME', 'Admin KampusJasa');
        $password = (string) env('SEED_ADMIN_PASSWORD', '');

        if ($password === '') {
            if (app()->environment('production')) {
                throw new RuntimeException('SEED_ADMIN_PASSWORD wajib diisi di produksi.');
            }

            $password = Str::password(16);
            $this->command?->warn("SEED_ADMIN_PASSWORD kosong. Kata sandi admin sementara: {$password}");
        }

        User::query()->updateOrCreate(
            ['email' => mb_strtolower($email)],
            [
                'nama' => $name,
                'password_hash' => $password,
                'role_aktif' => Role::Admin,
                'status' => UserStatus::Aktif,
                'punya_peran_penyedia' => false,
                'email_verified_at' => now(),
            ],
        );
    }
}
