<?php

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/', function () {
    return view('welcome');
})->name('home');



// Organization creation
Route::get('create-organization', function () {
    return view('create-organization');
})->name('org.create');

Route::middleware('auth')->group(function () {
    Route::post('create-organization', function (\Illuminate\Http\Request $request) {
        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:organizations,slug',
            'description' => 'nullable|string',
        ]);

        $org = \App\Models\Organization::create([
            'name' => $request->name,
            'slug' => $request->slug,
            'description' => $request->description,
            'created_by' => \Illuminate\Support\Facades\Auth::id(),
            'is_active' => 1,
        ]);

        // Add current user as admin
        $org->users()->attach(\Illuminate\Support\Facades\Auth::id(), [
            'role' => 'admin',
            'is_active' => 1,
        ]);

        return redirect()->route('org.dashboard', ['org' => $org->slug])->with('status', 'Organization created successfully!');
    })->name('org.store');
});

// Auth routes (guest middleware)
Route::middleware('guest')->group(function () {
    Route::get('register', [RegisterController::class, 'showRegister'])->name('register');
    Route::post('register', [RegisterController::class, 'register']);
    Route::get('api/organizations/search', [RegisterController::class, 'searchOrganizations'])->name('organizations.search');
    Route::get('api/groups/{organization}/search', [RegisterController::class, 'searchGroups'])->name('groups.search');
    Route::get('login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('login', [LoginController::class, 'login']);
});

// Logout
Route::post('logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// User routes (auth only, no org required)
Route::middleware('auth')->group(function () {
    Route::get('dashboard', [App\Http\Controllers\UserController::class, 'dashboard'])->name('user.dashboard');
    Route::get('profile', [App\Http\Controllers\UserController::class, 'profile'])->name('user.profile');
});

// Org-scoped routes (protected)
Route::group(['prefix' => 'org/{org}', 'middleware' => ['auth', 'org.belongs']], function () {
    // Dashboard
    Route::get('/', function ($org) {
        $organization = \App\Models\Organization::where('slug', $org)->firstOrFail();
        return view('dashboard', compact('organization'));
    })->name('org.dashboard');

    // Attendance
    Route::get('attendance', function ($org) {
        $organization = \App\Models\Organization::where('slug', $org)->firstOrFail();
        return view('attendance.index', compact('organization'));
    })->name('org.attendance.index');

    // User Attendance
    Route::get('my-attendance', function ($org) {
        $organization = \App\Models\Organization::where('slug', $org)->firstOrFail();
        $user = \Illuminate\Support\Facades\Auth::user();
        $groups = $user->groups()->where('organization_id', $organization->id)->get();
        return view('attendance.my-attendance', compact('organization', 'groups'));
    })->name('org.attendance.my');

    Route::post('my-attendance/{group}', function ($org, \App\Models\Group $group) {
        $organization = \App\Models\Organization::where('slug', $org)->firstOrFail();
        $user = \Illuminate\Support\Facades\Auth::user();

        // Validate user belongs to group and group belongs to org
        if (!$user->belongsToGroup($group) || $group->organization_id != $organization->id) {
            abort(403);
        }

        $validated = request()->validate([
            'status' => 'required|in:present,late,absent',
            'arrival_time' => 'nullable|date_format:H:i',
            'late_reason' => 'nullable|string',
            'other_reason' => 'nullable|string',
            'absent_reason' => 'nullable|string',
            'absent_other' => 'nullable|string',
        ]);

        $notes = null;
        if ($validated['status'] === 'late') {
            $reason = $validated['late_reason'] === 'other' ? $validated['other_reason'] : $validated['late_reason'];
            $notes = "Late at {$validated['arrival_time']}: {$reason}";
        } elseif ($validated['status'] === 'absent') {
            $reason = $validated['absent_reason'] === 'other' ? $validated['absent_other'] : $validated['absent_reason'];
            $notes = "Absent: {$reason}";
        }

        \App\Models\Attendance::updateOrCreate(
            [
                'user_id' => $user->id,
                'group_id' => $group->id,
                'marked_date' => today(),
            ],
            [
                'organization_id' => $organization->id,
                'status' => $validated['status'],
                'checked_in_at' => in_array($validated['status'], ['present', 'late']) ? now() : null,
                'check_in_type' => 'self',
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'notes' => $notes,
            ]
        );

        return back()->with('status', 'Attendance marked successfully!');
    })->name('org.attendance.mark');

    // Groups
    Route::get('groups', function ($org) {
        $organization = \App\Models\Organization::where('slug', $org)->firstOrFail();
        return view('groups.index', compact('organization'));
    })->name('org.groups.index');

    // Reports
    Route::get('reports', function ($org) {
        $organization = \App\Models\Organization::where('slug', $org)->firstOrFail();
        return view('reports.index', compact('organization'));
    })->name('org.reports.index');

    // Settings
    Route::get('settings', function ($org) {
        $organization = \App\Models\Organization::where('slug', $org)->firstOrFail();
        return view('settings.index', compact('organization'));
    })->name('org.settings.index');

    // Admin routes
    Route::middleware('can:admin,organization')->group(function () {
        Route::get('pending-users', function ($org) {
            $organization = \App\Models\Organization::where('slug', $org)->firstOrFail();
            $pendingUsers = $organization->users()->wherePivot('is_active', 0)->get();
            return view('admin.pending-users', compact('organization', 'pendingUsers'));
        })->name('org.admin.pending-users');

        Route::post('approve-user/{user}', function ($org, \App\Models\User $user) {
            $organization = \App\Models\Organization::where('slug', $org)->firstOrFail();
            $organization->users()->updateExistingPivot($user->id, ['is_active' => 1]);

            // Also activate group membership
            $group = $user->groups()->where('organization_id', $organization->id)->first();
            if ($group) {
                $group->allMembers()->updateExistingPivot($user->id, ['is_active' => 1]);
            }

            return back()->with('status', 'User approved successfully!');
        })->name('org.admin.approve-user');
    });
});
