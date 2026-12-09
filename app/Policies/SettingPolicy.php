<?php

namespace App\Policies;

use App\Models\Setting;
use App\Models\User;

class SettingPolicy
{
    public function manage(User $user, ?Setting $setting = null): bool
    {
        return $user->is_active && $user->isOwner();
    }
}
