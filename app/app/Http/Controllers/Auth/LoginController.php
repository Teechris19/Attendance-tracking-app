<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            $user = Auth::user();

            // Get organizations where user is active member
            $organizations = $user->organizations()
                ->wherePivot('is_active', 1)
                ->get();

            // If user is member of only one organization and is admin, redirect to org dashboard
            if ($organizations->count() === 1) {
                $org = $organizations->first();
                $userRole = $org->users()->where('user_id', $user->id)->first()->pivot->role ?? 'user';

                // If user is admin of this organization, redirect to org dashboard
                if ($userRole === 'admin') {
                    return redirect()->route('org.dashboard', ['org' => $org->slug]);
                }
            }

            // Otherwise, go to user dashboard
            return redirect()->route('user.dashboard');
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}