<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\InfoAplikasi;
use App\Models\User;

/** Info Aplikasi: Admin/Owner mengelola (Owner lolos lewat Gate::before). */
class InfoAplikasiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(RoleName::Admin->value);
    }

    public function view(User $user, InfoAplikasi $info): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, InfoAplikasi $info): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, InfoAplikasi $info): bool
    {
        return $this->viewAny($user);
    }
}
