<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Pesanan;
use App\Models\User;

class PesananPolicy
{
    public function view(User $user, Pesanan $pesanan): bool
    {
        return $user->isAdmin() || $pesanan->isParticipant($user->id);
    }

    public function act(User $user, Pesanan $pesanan): bool
    {
        return $pesanan->isParticipant($user->id);
    }
}
