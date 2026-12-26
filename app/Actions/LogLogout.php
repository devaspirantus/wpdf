<?php

namespace App\Actions;

use App\Models\User;

class LogLogout
{
    /**
     * Close the user's most recent still-open login, if any.
     */
    public function handle(User $user): void
    {
        $user->logins()
            ->whereNull('logout_at')
            ->orderByDesc('id')
            ->first()
            ?->update(['logout_at' => now()]);
    }
}
