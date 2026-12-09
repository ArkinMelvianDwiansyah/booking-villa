<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Villa;

class VillaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Villa $villa): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function update(User $user, Villa $villa): bool
    {
        return $user->is_active;
    }

    public function delete(User $user, Villa $villa): bool
    {
        return $user->is_active && $user->isOwner();
    }
}
