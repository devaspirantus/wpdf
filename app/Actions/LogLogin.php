<?php

namespace App\Actions;

use App\Models\Login;
use App\Models\User;
use Illuminate\Http\Request;

class LogLogin
{
    public function handle(User $user, Request $request): Login
    {
        return $user->logins()->create([
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent() ?? '',
            'login_at' => now(),
        ]);
    }
}
