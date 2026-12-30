<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use App\Models\User;

class AgentPasswordResetLinkController extends Controller
{
    public function create()
    {
        return view('agent.auth.forgot-password');
    }

    public function store(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $agent = User::where('email', $request->email)
            ->where('role', 'agent')
            ->first();

        if (!$agent) {
            return back()->withErrors([
                'email' => 'We could not find an agent account with that email address.',
            ]);
        }

        $status = Password::broker('users')->sendResetLink([
            'email' => $agent->email,
        ]);

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }
}