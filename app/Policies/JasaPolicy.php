<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Jasa;
use App\Models\User;

class JasaPolicy
{
    public function view(User $user, Jasa $jasa): bool
    {
        return $user->isAdmin() || $jasa->penyedia_id === $user->id;
    }

    public function update(User $user, Jasa $jasa): bool
    {
        return $jasa->penyedia_id === $user->id;
    }

    public function delete(User $user, Jasa $jasa): bool
    {
        return $jasa->penyedia_id === $user->id;
    }

    public function moderate(User $user): bool
    {
        return $user->isAdmin();
    }
}
