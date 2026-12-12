<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\Verifikasi;

class VerifikasiPolicy
{
    public function view(User $user, Verifikasi $verifikasi): bool
    {
        return $user->isAdmin() || $verifikasi->user_id === $user->id;
    }

    public function process(User $user): bool
    {
        return $user->isAdmin();
    }

    public function viewDocuments(User $user): bool
    {
        return $user->isAdmin();
    }
}
