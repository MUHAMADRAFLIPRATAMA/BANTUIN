<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\PenyediaProfil;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'no_whatsapp' => '08'.fake()->numerify('##########'),
            'password_hash' => 'password',
            'role_aktif' => Role::User,
            'status' => UserStatus::Aktif,
            'punya_peran_penyedia' => false,
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (): array => ['email_verified_at' => null]);
    }

    public function admin(): static
    {
        return $this->state(fn (): array => ['role_aktif' => Role::Admin]);
    }

    public function provider(): static
    {
        return $this->state(fn (): array => [
            'role_aktif' => Role::Jasa,
            'punya_peran_penyedia' => true,
        ])->afterCreating(function (User $user): void {
            PenyediaProfil::query()->firstOrCreate(
                ['user_id' => $user->id],
                ['nama_tampilan' => $user->nama],
            );
        });
    }

    public function suspended(): static
    {
        return $this->state(fn (): array => ['status' => UserStatus::Ditangguhkan]);
    }

    public function banned(): static
    {
        return $this->state(fn (): array => ['status' => UserStatus::Diblokir]);
    }
}
