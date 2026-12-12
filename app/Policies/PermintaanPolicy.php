<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PermintaanJasa;
use App\Models\User;

class PermintaanPolicy
{
    public function view(User $user, PermintaanJasa $permintaan): bool
    {
        return $user->isAdmin() || $permintaan->user_id === $user->id;
    }

    public function close(User $user, PermintaanJasa $permintaan): bool
    {
        return $permintaan->user_id === $user->id;
    }
}
