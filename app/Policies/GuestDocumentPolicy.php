<?php

namespace App\Policies;

use App\Models\GuestDocument;
use App\Models\User;

class GuestDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, GuestDocument $document): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function delete(User $user, GuestDocument $document): bool
    {
        return $user->is_active && $user->isOwner();
    }
}
