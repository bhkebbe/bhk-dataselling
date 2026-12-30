<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Guest
        |--------------------------------------------------------------------------
        |
        | Anyone who is not logged in and tries to access the admin
        | portal must be sent to the dedicated admin login page.
        |
        */

        if (!$user) {
            return redirect()->route('admin.login');
        }

        /*
        |--------------------------------------------------------------------------
        | Role protection
        |--------------------------------------------------------------------------
        |
        | Only administrators may access admin routes.
        |
        | Customers and agents remain on the requested URL and receive
        | a 403 response. Our custom error page can then display the
        | correct customer/agent layout.
        |
        */

        if (($user->role ?? null) !== 'admin') {
            abort(403, 'You are not authorized to access the admin area.');
        }

        return $next($request);
    }
}