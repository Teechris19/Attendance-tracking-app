<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function dashboard()
    {
        $user = Auth::user();

        // Get organizations where user is active member
        $organizations = $user->organizations()
            ->wherePivot('is_active', 1)
            ->get();

        // If user is only member of one organization and has admin role, redirect to org dashboard
        if ($organizations->count() === 1) {
            $org = $organizations->first();
            $userRole = $org->users()->where('user_id', $user->id)->first()->pivot->role ?? 'user';

            // If user is admin of this organization, redirect to org dashboard
            if ($userRole === 'admin') {
                return redirect()->route('org.dashboard', ['org' => $org->slug]);
            }
        }

        return view('user.dashboard', compact('user', 'organizations'));
    }

    public function profile()
    {
        $user = Auth::user();

        return view('user.profile', compact('user'));
    }
}