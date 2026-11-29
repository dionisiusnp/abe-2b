<?php

namespace App\Policies;

use App\Models\User;

/**
 * Settings global hanya superadmin (Section 3.1, 3.3). Role custom tidak
 * memegang `settings.manage` (Section 15).
 */
class LlmSettingPolicy
{
    public function manage(User $user): bool
    {
        return $user->can('settings.manage');
    }

    public function view(User $user): bool
    {
        return $user->can('settings.manage');
    }
}
