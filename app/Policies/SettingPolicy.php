<?php

namespace App\Policies;

use App\Models\User;

/**
 * Settings are managed through a single custom Filament page (not a resource), which
 * gates access itself via canAccess(). This exists only as a defensive fallback.
 */
class SettingPolicy
{
    public function before(User $user): ?bool
    {
        return $user->can('settings.manage') ? true : false;
    }
}
