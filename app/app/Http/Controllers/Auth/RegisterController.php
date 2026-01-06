<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Models\Organization;
use App\Models\Group;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class RegisterController
{
    public function showRegister()
    {
        return view('auth.register');
    }

    public function searchOrganizations(Request $request)
    {
        $query = $request->get('q', '');
        $organizations = Organization::where('name', 'like', "%{$query}%")
            ->where('is_active', 1)
            ->limit(10)
            ->get(['id', 'name', 'slug']);

        return response()->json($organizations);
    }

    public function searchGroups(Request $request, Organization $organization)
    {
        $query = $request->get('q', '');
        $groups = $organization->groups()
            ->where('name', 'like', "%{$query}%")
            ->where('is_active', 1)
            ->limit(10)
            ->get(['id', 'name']);

        return response()->json($groups);
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'org_name' => ['required', 'string', 'max:255'],
        ]);

        // Generate slug from org name
        $slug = \Illuminate\Support\Str::slug($validated['org_name']);
        $originalSlug = $slug;
        $counter = 1;
        while (\App\Models\Organization::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        // Create user
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        // Create organization
        $organization = Organization::create([
            'name' => $validated['org_name'],
            'slug' => $slug,
            'description' => null,
            'created_by' => $user->id,
            'is_active' => 1,
        ]);

        // Link user to organization as admin
        $user->organizations()->attach($organization->id, ['role' => 'admin', 'is_active' => 1]);

        event(new Registered($user));

        return redirect()->route('login')
            ->with('status', 'Organization and admin account created successfully! Please log in to access your organization.');
    }
}