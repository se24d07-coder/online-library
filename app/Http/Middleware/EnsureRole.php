<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Хэрэглэгчийн түвшнээр хандалт хязгаарлана.
 * Жишээ: ->middleware('role:staff,manager')
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            abort(403, 'Танд энэ хэсэгт хандах эрх байхгүй.');
        }

        return $next($request);
    }
}
