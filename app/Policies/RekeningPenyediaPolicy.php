<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\RekeningPenyedia;
use App\Models\User;

class RekeningPenyediaPolicy
{
    public function view(User $user, RekeningPenyedia $rekening): bool
    {
        return $user->isAdmin() || $rekening->penyedia_id === $user->id;
    }

    public function verify(User $user): bool
    {
        return $user->isAdmin();
    }
}
