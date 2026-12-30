<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
        $role
    ): Response {

        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Not authenticated
        |--------------------------------------------------------------------------
        */

        if (!$user) {
            return redirect()->route('login');
        }


        /*
        |--------------------------------------------------------------------------
        | Wrong role
        |--------------------------------------------------------------------------
        */

        if ($user->role !== $role) {

            abort(403);
        }


        return $next($request);
    }
}