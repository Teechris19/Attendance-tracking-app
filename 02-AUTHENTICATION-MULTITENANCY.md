# 02 - AUTHENTICATION & MULTI-TENANCY

## Overview

This module implements:
1. **Email + Password Authentication** (Laravel Auth)
2. **Strong Multi-Tenancy** (Organization isolation)
3. **Role-Based Access Control** (Admin / Member)
4. **Session-Based + API Token Support** (Sanctum)

---

## Authentication Flow

### User Registration

**Flow**:
```
User fills signup form
    ↓
Create User account (email + password)
    ↓
Create Organization (optional: if org_slug empty, create one)
    ↓
Create UserOrganization pivot (user → org with 'admin' role)
    ↓
Redirect to org dashboard
```

**Code** (`app/Http/Controllers/Auth/RegisterController.php`):

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Models\Organization;
use App\Models\UserOrganization;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RegisterController
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'org_name' => 'required|string|max:255',
            'org_slug' => 'nullable|string|unique:organizations,slug',
        ]);

        // 1. Create user
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        // 2. Create organization
        $org_slug = $validated['org_slug'] ?? Str::slug($validated['org_name'] . '-' . Str::random(4));
        $organization = Organization::create([
            'name' => $validated['org_name'],
            'slug' => $org_slug,
            'created_by' => $user->id,
            'timezone' => 'UTC', // User selects later
        ]);

        // 3. Link user to org with admin role
        UserOrganization::create([
            'user_id' => $user->id,
            'organization_id' => $organization->id,
            'role' => 'admin',
        ]);

        // 4. Authenticate and redirect
        auth()->login($user);
        return redirect()->route('org.dashboard', ['org' => $organization->slug]);
    }
}
```

**Blade Template** (`resources/views/auth/register.blade.php`):

```blade
<form action="{{ route('register') }}" method="POST">
    @csrf
    
    <!-- User Info -->
    <div class="form-group">
        <label>Name</label>
        <input type="text" name="name" required>
    </div>
    
    <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" required>
    </div>
    
    <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" required>
    </div>
    
    <div class="form-group">
        <label>Confirm Password</label>
        <input type="password" name="password_confirmation" required>
    </div>
    
    <!-- Organization Info -->
    <div class="form-group">
        <label>Organization Name (School, Church, Office, etc.)</label>
        <input type="text" name="org_name" required>
    </div>
    
    <div class="form-group">
        <label>Organization URL Slug (optional)</label>
        <input type="text" name="org_slug" placeholder="auto-generated if empty">
    </div>
    
    <button type="submit" class="btn btn-primary">Create Account</button>
</form>
```

---

### User Login

**Flow**:
```
User enters email + password
    ↓
Validate credentials
    ↓
Load user's orgs
    ↓
Redirect to default org dashboard (or org selection if multiple)
```

**Code** (`app/Http/Controllers/Auth/LoginController.php`):

```php
<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Support\Facades\Auth;

class LoginController
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            
            // Get user's first org
            $org = auth()->user()->organizations()->first();
            
            if ($org) {
                return redirect()->route('org.dashboard', ['org' => $org->slug]);
            }
            
            // Fallback: org selection page
            return redirect()->route('org.select');
        }

        return back()->withErrors(['email' => 'Invalid credentials.']);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }
}
```

**Login Blade** (`resources/views/auth/login.blade.php`):

```blade
<form action="{{ route('login') }}" method="POST">
    @csrf
    
    <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" required autofocus>
    </div>
    
    <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" required>
    </div>
    
    <div class="checkbox">
        <label>
            <input type="checkbox" name="remember"> Remember Me
        </label>
    </div>
    
    <button type="submit" class="btn btn-primary">Login</button>
    <a href="{{ route('password.request') }}">Forgot Password?</a>
</form>
```

---

## Multi-Tenancy: Data Isolation

### Middleware: `EnsureOrgBelongs`

**Purpose**: Verify user has access to requested org before processing request.

**File** (`app/Http/Middleware/EnsureOrgBelongs.php`):

```php
<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Organization;
use Illuminate\Http\Request;

class EnsureOrgBelongs
{
    public function handle(Request $request, Closure $next)
    {
        $org_slug = $request->route('org');
        
        if (!$org_slug) {
            return $next($request);
        }

        // Find org by slug
        $org = Organization::where('slug', $org_slug)->first();
        
        if (!$org) {
            return abort(404, 'Organization not found');
        }

        // Verify authenticated user belongs to this org
        if (!auth()->check() || !auth()->user()->organizations()->where('organizations.id', $org->id)->exists()) {
            return abort(403, 'Unauthorized to access this organization');
        }

        // Store org in request context
        $request->setOrganization($org);

        return $next($request);
    }
}
```

**Register Middleware** (`app/Http/Kernel.php`):

```php
protected $routeMiddleware = [
    // ... other middleware
    'org.belongs' => \App\Http\Middleware\EnsureOrgBelongs::class,
];
```

### Route Protection

**File** (`routes/web.php`):

```php
<?php

Route::get('/', [HomeController::class, 'index'])->name('home');

// Auth routes (public)
Route::group(['middleware' => 'guest'], function () {
    Route::get('register', [RegisterController::class, 'showRegister'])->name('register');
    Route::post('register', [RegisterController::class, 'register']);
    Route::get('login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('login', [LoginController::class, 'login']);
});

// Org-scoped routes (protected)
Route::group(['prefix' => 'org/{org}', 'middleware' => ['auth', 'org.belongs']], function () {
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('org.dashboard');
    
    // Attendance
    Route::get('attendance', [AttendanceController::class, 'index'])->name('org.attendance.index');
    Route::get('attendance/checkin', [AttendanceController::class, 'checkin'])->name('org.attendance.checkin');
    
    // Groups
    Route::get('groups', [GroupController::class, 'index'])->name('org.groups.index');
    Route::post('groups', [GroupController::class, 'store'])->name('org.groups.store');
    
    // Reports
    Route::get('reports', [ReportController::class, 'index'])->name('org.reports.index');
    Route::get('reports/export', [ReportController::class, 'export'])->name('org.reports.export');
    
    // Settings
    Route::get('settings', [SettingsController::class, 'index'])->name('org.settings.index');
    Route::post('settings', [SettingsController::class, 'update'])->name('org.settings.update');
});

Route::post('logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');
```

### Helper: Request Extension

**File** (`app/Http/Requests/Request.php`):

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FormRequest extends \Illuminate\Foundation\Http\FormRequest
{
    protected $organization;

    public function setOrganization($org)
    {
        $this->organization = $org;
        return $this;
    }

    public function organization()
    {
        return $this->organization ?? auth()->user()->organizations()->firstOrFail();
    }
}
```

---

## Role-Based Access Control (RBAC)

### Roles Definition

| Role   | Permissions |
|--------|------------|
| Admin  | Create/edit groups, set attendance rules, view all reports, manage users, configure settings |
| Member | Self check-in, view own attendance history, view group attendance (if assigned) |

### Authorization Policy

**File** (`app/Policies/GroupPolicy.php`):

```php
<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Group;

class GroupPolicy
{
    public function create(User $user, Group $group)
    {
        return $user->isAdminOf($group->organization);
    }

    public function update(User $user, Group $group)
    {
        return $user->isAdminOf($group->organization);
    }

    public function delete(User $user, Group $group)
    {
        return $user->isAdminOf($group->organization);
    }

    public function viewMembers(User $user, Group $group)
    {
        return $user->isAdminOf($group->organization) || 
               $user->belongsToGroup($group);
    }
}
```

**Helper Methods** (`app/Models/User.php`):

```php
<?php

public function isAdminOf(Organization $org): bool
{
    return $this->organizations()
        ->where('organizations.id', $org->id)
        ->wherePivot('role', 'admin')
        ->exists();
}

public function isMemberOf(Organization $org): bool
{
    return $this->organizations()
        ->where('organizations.id', $org->id)
        ->exists();
}

public function belongsToGroup(Group $group): bool
{
    return $this->groups()
        ->where('groups.id', $group->id)
        ->wherePivot('is_active', 1)
        ->exists();
}

public function org(): Organization
{
    return $this->organizations()->first();
}
```

---

## API Token Support (Sanctum)

**For future mobile/API access**:

**File** (`app/Http/Controllers/Api/TokenController.php`):

```php
<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;

class TokenController
{
    public function issueToken(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'device_name' => 'required|string',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        return response()->json([
            'token' => $user->createToken($validated['device_name'])->plainTextToken,
        ]);
    }

    public function revokeToken(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Token revoked']);
    }
}
```

---

## Session Management

**Config** (`config/session.php`):

```php
'lifetime' => 120,  // 2 hours
'expire_on_close' => false,
'encrypt' => true,  // Encrypt session data
'secure' => true,   // HTTPS only
'http_only' => true, // No JS access
'same_site' => 'lax', // CSRF protection
```

---

## Password Reset Flow

**File** (`app/Http/Controllers/Auth/PasswordResetController.php`):

```php
<?php

public function sendResetLink(Request $request)
{
    $request->validate(['email' => 'required|email']);

    Password::sendResetLink(
        $request->only('email')
    );

    return back()->with('status', 'Password reset link sent to your email.');
}

public function resetPassword(Request $request)
{
    $validated = $request->validate([
        'token' => 'required',
        'email' => 'required|email',
        'password' => 'required|min:8|confirmed',
    ]);

    Password::reset(
        $request->only('email', 'password', 'password_confirmation', 'token'),
        function ($user, $password) {
            $user->password = Hash::make($password);
            $user->save();
        }
    );

    return redirect()->route('login')->with('status', 'Password reset successful.');
}
```

---

## Testing

**File** (`tests/Feature/AuthTest.php`):

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Organization;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_user_can_register()
    {
        $response = $this->post('/register', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'org_name' => 'Test School',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'john@example.com']);
        $this->assertDatabaseHas('organizations', ['name' => 'Test School']);
    }

    public function test_user_cannot_access_other_org()
    {
        $user1 = User::factory()->create();
        $org1 = Organization::factory()->create();
        $org2 = Organization::factory()->create();

        $user1->organizations()->attach($org1, ['role' => 'admin']);

        $this->actingAs($user1)
            ->get("/org/{$org2->slug}")
            ->assertForbidden();
    }

    public function test_member_cannot_edit_group()
    {
        $user = User::factory()->create();
        $org = Organization::factory()->create();
        $group = Group::factory()->create(['organization_id' => $org->id]);

        $user->organizations()->attach($org, ['role' => 'member']);

        $this->actingAs($user)
            ->put("/org/{$org->slug}/groups/{$group->id}", ['name' => 'Updated'])
            ->assertForbidden();
    }
}
```

---

## Security Checklist

- ✅ Passwords hashed (bcrypt)
- ✅ CSRF protection (CSRF token in forms)
- ✅ XSS protection (Blade escaping)
- ✅ SQL injection prevention (Eloquent ORM)
- ✅ Session hijacking prevention (regenerate token on login)
- ✅ Org-level data isolation (middleware + global scopes)
- ✅ HTTPS enforced (secure flag)
- ✅ Rate limiting (coming in module)

---

**Next**: See 03-ATTENDANCE-TRACKING.md for attendance system implementation.
