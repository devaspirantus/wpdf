<?php

namespace App\Http\Middleware;

<<<<<<< HEAD
use App\Enums\Role;
=======
>>>>>>> origin/master
use App\Enums\Station;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStationAccess
{
    public function handle(Request $request, Closure $next, string $station): Response
    {
        $station = Station::from($station);
        $user = $request->user();

<<<<<<< HEAD
        if ($user === null || ($user->role !== Role::admin && $user->role->value !== $station->value)) {
=======
        if ($user === null || $user->role->value !== $station->value) {
>>>>>>> origin/master
            abort(403, 'غير مصرح لك بالدخول لهذه المحطة');
        }

        return $next($request);
    }
}
