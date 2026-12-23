<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Support\HasPublicId;
use App\Support\PhoneNumber;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
 * @property string|null $no_whatsapp_hash
 * @property string|null $google_id
 * @property string|null $avatar
 * @property string|null $password_hash
 * @property Role $role_aktif
 * @property UserStatus $status
 * @property bool $punya_peran_penyedia
 * @property Carbon|null $email_verified_at
 * @property bool $email_kampus
 * @property string|null $email_kampus_domain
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
        'google_id',
        'avatar',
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
            'email_kampus' => 'boolean',
        ];
    }

    public function getAuthPassword(): ?string
    {
        return $this->password_hash;
    }

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if ($user->isDirty('no_whatsapp')) {
                $user->setAttribute('no_whatsapp_hash', PhoneNumber::hash($user->no_whatsapp));
            }
        });
    }

    public static function findByIdentifier(string $identifier): ?self
    {
        $identifier = trim($identifier);

        if (str_contains($identifier, '@')) {
            return self::query()->where('email', mb_strtolower($identifier))->first();
        }

        $hash = PhoneNumber::hash($identifier);

        if ($hash === null) {
            return null;
        }

        return self::query()->where('no_whatsapp_hash', $hash)->first();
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

    /**
     * @return HasMany<Verifikasi, $this>
     */
    public function verifikasi(): HasMany
    {
        return $this->hasMany(Verifikasi::class, 'user_id');
    }

    /**
     * @return HasMany<RekeningPenyedia, $this>
     */
    public function rekening(): HasMany
    {
        return $this->hasMany(RekeningPenyedia::class, 'penyedia_id');
    }

    /**
     * @return HasMany<RiwayatStatusAkun, $this>
     */
    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatusAkun::class, 'user_id');
    }

    /**
     * @return HasMany<Jasa, $this>
     */
    public function jasa(): HasMany
    {
        return $this->hasMany(Jasa::class, 'penyedia_id');
    }

    /**
     * @return HasMany<Favorit, $this>
     */
    public function favorit(): HasMany
    {
        return $this->hasMany(Favorit::class, 'user_id');
    }

    /**
     * @return HasMany<Notifikasi, $this>
     */
    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'user_id');
    }

    /**
     * @return HasMany<PreferensiNotifikasi, $this>
     */
    public function preferensiNotifikasi(): HasMany
    {
        return $this->hasMany(PreferensiNotifikasi::class, 'user_id');
    }

    /**
     * @return HasMany<Pesan, $this>
     */
    public function pesan(): HasMany
    {
        return $this->hasMany(Pesan::class, 'pengirim_id');
    }

    public function currentTokenId(): ?int
    {
        $token = $this->currentAccessToken();

        if ($token === null || ! method_exists($token, 'getKey')) {
            return null;
        }

        return (int) $token->getKey();
    }

    public function revokeCurrentToken(): void
    {
        $token = $this->currentAccessToken();

        if ($token !== null && method_exists($token, 'delete')) {
            $token->delete();
        }
    }
}
