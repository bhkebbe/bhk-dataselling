<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class ReferralController extends Controller
{
    /**
     * Display the logged-in user's referral page.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        // Get all users referred by the current user.
        $referrals = $user->referrals()
            ->latest()
            ->paginate(20)
            ->withQueryString();

        // Count total referrals.
        $totalReferrals = $user->referrals()->count();

        // Generate the registration link containing the user's referral code.
        $referralLink = url('/register?ref=' . $user->referral_code);

        // Use the correct view for the user's role.
        $view = $user->role === 'agent'
            ? 'agent.referrals.index'
            : 'referrals.index';

        return view($view, compact(
            'user',
            'referrals',
            'totalReferrals',
            'referralLink'
        ));
    }
}
