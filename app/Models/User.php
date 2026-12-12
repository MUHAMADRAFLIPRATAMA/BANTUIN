<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Support\HasPublicId;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property string $public_id
 * @property string $nama
 * @property string $email
 * @property string|null $no_whatsapp
 * @property string $password_hash
 * @property Role $role_aktif
 * @property UserStatus $status
 * @property bool $punya_peran_penyedia
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $terakhir_aktif_pada
 * @property Carbon|null $dihapus_pada
 * @property-read PenyediaProfil|null $penyediaProfil
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasPublicId, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'nama',
        'email',
        'no_whatsapp',
        'password_hash',
        'foto',
        'bio',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'terakhir_aktif_pada' => 'datetime',
            'dihapus_pada' => 'datetime',
            'password_hash' => 'hashed',
            'no_whatsapp' => 'encrypted',
            'role_aktif' => Role::class,
            'status' => UserStatus::class,
            'punya_peran_penyedia' => 'boolean',
        ];
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    /**
     * @return HasOne<PenyediaProfil, $this>
     */
    public function penyediaProfil(): HasOne
    {
        return $this->hasOne(PenyediaProfil::class, 'user_id');
    }

    public function isAdmin(): bool
    {
        return $this->role_aktif === Role::Admin;
    }

    public function hasRole(Role $role): bool
    {
        return $this->role_aktif === $role;
    }

    public function isVerifiedProvider(): bool
    {
        return $this->penyediaProfil?->status_verifikasi === VerificationStatus::Terverifikasi;
    }
}
