<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuditorAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role !== Role::auditor) {
            abort(403, 'غير مصرح لك بالدخول لهذه المحطة');
        }

        return $next($request);
    }
}
