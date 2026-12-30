<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePhoneNumber
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user &&
            in_array($user->role, ['customer', 'agent'], true) &&
            blank($user->phone)
        ) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please add your phone number to your profile before making transactions.',
                    'redirect' => $user->role === 'agent'
                        ? route('agent.profile.edit')
                        : route('profile.edit'),
                ], 422);
            }

            return redirect()
                ->route(
                    $user->role === 'agent'
                        ? 'agent.profile.edit'
                        : 'profile.edit'
                )
                ->with(
                    'warning',
                    'Please add your phone number before making transactions.'
                );
        }

        return $next($request);
    }
}
