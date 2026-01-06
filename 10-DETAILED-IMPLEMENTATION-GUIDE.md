# 10 - DETAILED IMPLEMENTATION GUIDE

## Complete Step-by-Step Development Instructions

This document provides granular implementation details for each feature module.

---

## PART 1: PROJECT INITIALIZATION

### 1.1 Create Laravel Project

```bash
# Create project
composer create-project laravel/laravel attendanceApp "11.*"
cd attendanceApp

# Or if you prefer specific version
laravel new attendanceApp --php=8.1

# Navigate to project
cd attendanceApp
```

### 1.2 Install Core Dependencies

```bash
# Livewire 3
composer require livewire/livewire

# Laravel Sanctum (API authentication)
composer require laravel/sanctum

# Excel export (optional for Phase 2)
composer require maatwebsite/excel

# PDF generation (optional for Phase 2)
composer require dompdf/dompdf

# Testing
composer require --dev pest/pest

# Code quality
composer require --dev phpstan/phpstan
composer require --dev laravel/pint

# Debugging
composer require --dev laravel/telescope
```

### 1.3 NPM Dependencies

```bash
# Install frontend dependencies
npm install

# Install Tailwind CSS
npm install -D tailwindcss postcss autoprefixer
npx tailwindcss init -p

# Install Alpine.js (for interactive elements)
npm install alpinejs

# Install Chart.js (for dashboards)
npm install chart.js
```

### 1.4 Configure Tailwind CSS

**File** (`tailwind.config.js`):

```js
export default {
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
    "./app/Livewire/**/*.php",
  ],
  theme: {
    extend: {
      colors: {
        primary: '#3B82F6',
        secondary: '#10B981',
      },
    },
  },
  plugins: [],
}
```

**File** (`resources/css/app.css`):

```css
@tailwind base;
@tailwind components;
@tailwind utilities;

@layer components {
  .btn {
    @apply px-4 py-2 rounded-lg font-semibold transition;
  }
  
  .btn-primary {
    @apply bg-blue-600 text-white hover:bg-blue-700;
  }
  
  .btn-secondary {
    @apply bg-gray-300 text-gray-800 hover:bg-gray-400;
  }
  
  .form-input {
    @apply w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-blue-500;
  }
  
  .card {
    @apply bg-white rounded-lg shadow p-6;
  }
}
```

### 1.5 Create Base Directory Structure

```bash
# Models
mkdir -p app/Models

# Services
mkdir -p app/Services

# Livewire Components
mkdir -p app/Livewire/{Auth,Dashboard,Attendance,Groups,Reports,Security,Admin,Settings}

# Views
mkdir -p resources/views/{layouts,auth,dashboard,organizations,groups,attendance,reports,security,admin,settings}

# Traits
mkdir -p app/Traits

# Events
mkdir -p app/Events

# Jobs (for async tasks)
mkdir -p app/Jobs

# Database
mkdir -p database/{migrations,seeders,factories}

# Tests
mkdir -p tests/{Feature,Unit}
```

### 1.6 Configure Environment

**File** (`.env`):

```env
APP_NAME="AttendanceApp"
APP_ENV=local
APP_KEY=base64:...
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=attendance_app
DB_USERNAME=root
DB_PASSWORD=

# Mail (for future notifications)
MAIL_MAILER=mailtrap
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password

# Storage (for logo uploads)
FILESYSTEM_DISK=local

# Session
SESSION_DRIVER=cookie
SESSION_LIFETIME=120

# Cache
CACHE_DRIVER=file

# Queue
QUEUE_CONNECTION=sync

# Timezone
APP_TIMEZONE=UTC
```

### 1.7 Initialize Git Repository

```bash
# Initialize git
git init
git add .
git commit -m "Initial commit: Laravel + Livewire scaffolding"

# Add remote
git remote add origin https://github.com/yourusername/attendanceApp.git
git branch -M main
git push -u origin main
```

---

## PART 2: DATABASE SETUP

### 2.1 Create Migration Files

**File** (`database/migrations/2025_01_01_000001_create_users_table.php`):

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();

            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
```

**File** (`database/migrations/2025_01_01_000002_create_organizations_table.php`):

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('logo_url')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country')->nullable();
            $table->string('timezone')->default('UTC');
            $table->boolean('is_active')->default(1);
            $table->string('subscription_tier')->default('free');
            $table->integer('max_users')->default(50);
            $table->integer('max_groups')->default(10);
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index('slug');
            $table->index('subscription_tier');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};
```

**File** (`database/migrations/2025_01_01_000003_create_user_organization_table.php`):

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_organization', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('organization_id')->constrained('organizations')->onDelete('cascade');
            $table->enum('role', ['admin', 'member'])->default('member');
            $table->boolean('is_active')->default(1);
            $table->timestamps();

            $table->unique(['user_id', 'organization_id']);
            $table->index('organization_id');
            $table->index('role');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_organization');
    }
};
```

**File** (`database/migrations/2025_01_01_000004_create_groups_table.php`):

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->onDelete('cascade');
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('group_type', ['class', 'department', 'event', 'team'])->default('class');
            $table->string('color')->nullable();
            $table->boolean('is_active')->default(1);
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index('organization_id');
            $table->index('is_active');
            $table->fullText('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('groups');
    }
};
```

**File** (`database/migrations/2025_01_01_000005_create_group_members_table.php`):

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->boolean('is_active')->default(1);
            $table->timestamp('enrolled_at')->nullable();
            $table->timestamp('unenrolled_at')->nullable();
            $table->timestamps();

            $table->unique(['group_id', 'user_id']);
            $table->index('user_id');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_members');
    }
};
```

**File** (`database/migrations/2025_01_01_000006_create_attendance_rules_table.php`):

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->onDelete('cascade');
            $table->string('name');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->integer('grace_period_minutes')->default(15);
            $table->boolean('require_checkin')->default(1);
            $table->boolean('require_checkout')->default(0);
            $table->boolean('allow_self_checkin')->default(1);
            $table->boolean('is_active')->default(1);
            $table->json('day_of_week')->nullable(); // ["Monday", "Wednesday", ...]
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index('organization_id');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_rules');
    }
};
```

**File** (`database/migrations/2025_01_01_000007_create_attendance_table.php`):

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->onDelete('cascade');
            $table->foreignId('group_id')->constrained('groups')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('attendance_rule_id')->nullable()->constrained('attendance_rules')->onDelete('set null');
            $table->enum('status', ['present', 'absent', 'late', 'excused'])->default('present');
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('checked_out_at')->nullable();
            $table->enum('check_in_type', ['self', 'admin', 'api', 'system'])->default('self');
            $table->date('marked_date');
            $table->ipAddress('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['user_id', 'group_id', 'marked_date']);
            $table->index('organization_id');
            $table->index('group_id');
            $table->index('marked_date');
            $table->index('status');
            $table->index(['organization_id', 'marked_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance');
    }
};
```

**File** (`database/migrations/2025_01_01_000008_create_attendance_logs_table.php`):

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->constrained('attendance')->onDelete('cascade');
            $table->foreignId('organization_id')->constrained('organizations')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->enum('event_type', [
                'checkin',
                'checkout',
                'manual_edit',
                'duplicate_attempt',
                'location_mismatch',
                'ip_anomaly',
                'system_auto'
            ])->default('checkin');
            $table->text('message')->nullable();
            $table->ipAddress('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('organization_id');
            $table->index('user_id');
            $table->index('event_type');
            $table->index(['organization_id', 'event_type', 'created_at']);
            $table->index(['ip_address', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_logs');
    }
};
```

### 2.2 Run Migrations

```bash
# Create database first
mysql -u root -e "CREATE DATABASE attendance_app DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Run migrations
php artisan migrate

# Verify
php artisan migrate:status
```

---

## PART 3: MODEL CREATION

### 3.1 Update User Model

**File** (`app/Models/User.php`):

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    // Relationships
    public function organizations()
    {
        return $this->belongsToMany(Organization::class, 'user_organization')
            ->withPivot('role', 'is_active')
            ->withTimestamps();
    }

    public function groups()
    {
        return $this->belongsToMany(Group::class, 'group_members')
            ->withPivot('is_active', 'enrolled_at', 'unenrolled_at')
            ->wherePivot('is_active', 1);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->whereNull('deleted_at');
    }

    // Helpers
    public function isAdminOf(Organization $org): bool
    {
        return $this->organizations()
            ->where('organizations.id', $org->id)
            ->wherePivot('role', 'admin')
            ->wherePivot('is_active', 1)
            ->exists();
    }

    public function isMemberOf(Organization $org): bool
    {
        return $this->organizations()
            ->where('organizations.id', $org->id)
            ->wherePivot('is_active', 1)
            ->exists();
    }

    public function belongsToGroup(Group $group): bool
    {
        return $this->groups()
            ->where('groups.id', $group->id)
            ->wherePivot('is_active', 1)
            ->exists();
    }

    public function org()
    {
        return $this->organizations()->first();
    }

    public function canAccessOrganization(Organization $org): bool
    {
        return $this->isMemberOf($org);
    }
}
```

### 3.2 Create Organization Model

**File** (`app/Models/Organization.php`):

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Organization extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'slug',
        'name',
        'description',
        'logo_url',
        'phone',
        'address',
        'city',
        'state',
        'country',
        'timezone',
        'is_active',
        'subscription_tier',
        'max_users',
        'max_groups',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Relationships
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_organization')
            ->withPivot('role', 'is_active')
            ->withTimestamps();
    }

    public function groups()
    {
        return $this->hasMany(Group::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function attendanceRules()
    {
        return $this->hasMany(AttendanceRule::class);
    }

    public function subscription()
    {
        return $this->hasOne(Subscription::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }

    public function scopeBySlug($query, $slug)
    {
        return $query->where('slug', $slug);
    }

    // Helpers
    public function getUserCount(): int
    {
        return $this->users()->wherePivot('is_active', 1)->count();
    }

    public function getGroupCount(): int
    {
        return $this->groups()->where('is_active', 1)->count();
    }

    public function canAddUser(): bool
    {
        return $this->getUserCount() < $this->max_users;
    }

    public function canAddGroup(): bool
    {
        return $this->getGroupCount() < $this->max_groups;
    }
}
```

### 3.3 Create Other Models

Create remaining models with relationships...

**File** (`app/Models/Group.php`):

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Group extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'name',
        'description',
        'group_type',
        'color',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'group_members', 'group_id', 'user_id')
            ->withPivot('enrolled_at', 'unenrolled_at', 'is_active')
            ->wherePivot('is_active', 1)
            ->withTimestamps();
    }

    public function allMembers()
    {
        return $this->belongsToMany(User::class, 'group_members', 'group_id', 'user_id')
            ->withPivot('enrolled_at', 'unenrolled_at', 'is_active')
            ->withTimestamps();
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }

    public function getMemberCount(): int
    {
        return $this->members()->count();
    }

    public function getPresentCount($date = null): int
    {
        $date = $date ?? today();
        return $this->attendances()
            ->whereDate('marked_date', $date)
            ->whereIn('status', ['present', 'late'])
            ->count();
    }

    public function getAbsentCount($date = null): int
    {
        $date = $date ?? today();
        return $this->attendances()
            ->whereDate('marked_date', $date)
            ->where('status', 'absent')
            ->count();
    }

    public function getAttendancePercentage($date = null): float
    {
        $date = $date ?? today();
        $total = $this->getMemberCount();

        if ($total === 0) {
            return 0;
        }

        $present = $this->getPresentCount($date);
        return round(($present / $total) * 100, 2);
    }
}
```

---

## PART 4: AUTHENTICATION SETUP

### 4.1 Create Registration Controller

**File** (`app/Http/Controllers/Auth/RegisterController.php`):

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Models\Organization;
use App\Models\UserOrganization;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RegisterController
{
    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'org_name' => ['required', 'string', 'max:255'],
            'org_slug' => ['nullable', 'string', 'unique:organizations,slug'],
        ]);

        // Create user
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        // Create organization
        $org_slug = $validated['org_slug'] ?? Str::slug($validated['org_name'] . '-' . Str::random(4));
        
        $organization = Organization::create([
            'name' => $validated['org_name'],
            'slug' => $org_slug,
            'timezone' => 'UTC',
            'created_by' => $user->id,
        ]);

        // Link user to organization as admin
        $user->organizations()->attach($organization->id, ['role' => 'admin']);

        // Authenticate
        Auth::login($user);
        event(new Registered($user));

        return redirect()->route('org.dashboard', ['org' => $organization->slug])
            ->with('status', 'Organization created successfully!');
    }
}
```

### 4.2 Create Login Controller

**File** (`app/Http/Controllers/Auth/LoginController.php`):

```php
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

            $org = auth()->user()->organizations()
                ->wherePivot('is_active', 1)
                ->first();

            if ($org) {
                return redirect()->intended(route('org.dashboard', ['org' => $org->slug]));
            }

            return redirect()->route('org.select');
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
```

### 4.3 Create Auth Routes

**File** (`routes/web.php`):

```php
<?php

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/', function () {
    return view('welcome');
})->name('home');

// Auth routes (guest middleware)
Route::middleware('guest')->group(function () {
    Route::get('register', [RegisterController::class, 'showRegister'])->name('register');
    Route::post('register', [RegisterController::class, 'register']);
    Route::get('login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('login', [LoginController::class, 'login']);
});

// Logout
Route::post('logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
```

### 4.4 Create Auth Blade Views

**File** (`resources/views/auth/register.blade.php`):

```blade
@extends('layouts.auth')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <div>
            <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
                Create your account
            </h2>
            <p class="mt-2 text-center text-sm text-gray-600">
                Get started with AttendanceApp
            </p>
        </div>

        <form class="mt-8 space-y-6" action="{{ route('register') }}" method="POST">
            @csrf

            <div class="rounded-md shadow-sm -space-y-px">
                <div>
                    <label for="name" class="sr-only">Full Name</label>
                    <input 
                        id="name" 
                        name="name" 
                        type="text" 
                        required 
                        class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-t-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm"
                        placeholder="Full Name"
                        value="{{ old('name') }}"
                    >
                    @error('name')<span class="text-red-500 text-sm">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label for="email" class="sr-only">Email address</label>
                    <input 
                        id="email" 
                        name="email" 
                        type="email" 
                        required 
                        class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm"
                        placeholder="Email"
                        value="{{ old('email') }}"
                    >
                    @error('email')<span class="text-red-500 text-sm">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label for="password" class="sr-only">Password</label>
                    <input 
                        id="password" 
                        name="password" 
                        type="password" 
                        required 
                        class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm"
                        placeholder="Password (min 8 characters)"
                    >
                    @error('password')<span class="text-red-500 text-sm">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label for="password_confirmation" class="sr-only">Confirm Password</label>
                    <input 
                        id="password_confirmation" 
                        name="password_confirmation" 
                        type="password" 
                        required 
                        class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-b-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm"
                        placeholder="Confirm Password"
                    >
                </div>
            </div>

            <!-- Organization Info -->
            <div class="pt-4 border-t">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Organization Details</h3>

                <div>
                    <label for="org_name" class="block text-sm font-medium text-gray-700">Organization Name</label>
                    <input 
                        id="org_name" 
                        name="org_name" 
                        type="text" 
                        required 
                        class="form-input mt-1"
                        placeholder="e.g., Lincoln High School, Grace Church, Tech Startup"
                        value="{{ old('org_name') }}"
                    >
                    @error('org_name')<span class="text-red-500 text-sm">{{ $message }}</span>@enderror
                </div>

                <div class="mt-4">
                    <label for="org_slug" class="block text-sm font-medium text-gray-700">URL Slug (optional)</label>
                    <div class="mt-1 flex rounded-md shadow-sm">
                        <span class="inline-flex items-center px-3 rounded-l-md border border-r-0 border-gray-300 bg-gray-50 text-gray-500">
                            app.com/org/
                        </span>
                        <input 
                            id="org_slug" 
                            name="org_slug" 
                            type="text" 
                            class="flex-1 min-w-0 block w-full px-3 py-2 rounded-none rounded-r-md border border-gray-300 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                            placeholder="auto-generated if empty"
                            value="{{ old('org_slug') }}"
                        >
                    </div>
                    @error('org_slug')<span class="text-red-500 text-sm">{{ $message }}</span>@enderror
                </div>
            </div>

            <div>
                <button type="submit" class="btn btn-primary w-full">
                    Create Account & Organization
                </button>
            </div>

            <p class="text-center text-sm text-gray-600">
                Already have an account?
                <a href="{{ route('login') }}" class="font-medium text-blue-600 hover:text-blue-500">
                    Sign in
                </a>
            </p>
        </form>
    </div>
</div>
@endsection
```

---

## PART 5: MIDDLEWARE SETUP

### 5.1 Create Organization Middleware

**File** (`app/Http/Middleware/EnsureOrgBelongs.php`):

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Organization;

class EnsureOrgBelongs
{
    public function handle(Request $request, Closure $next)
    {
        $org_slug = $request->route('org');

        if (!$org_slug) {
            return $next($request);
        }

        // Find organization
        $organization = Organization::where('slug', $org_slug)
            ->where('is_active', 1)
            ->firstOrFail();

        // Verify user has access
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        if (!auth()->user()->isMemberOf($organization)) {
            abort(403, 'You do not have access to this organization');
        }

        // Store in request
        $request->organization = $organization;

        return $next($request);
    }
}
```

### 5.2 Register Middleware

**File** (`app/Http/Kernel.php`):

```php
protected $routeMiddleware = [
    // ... existing middleware
    'org.belongs' => \App\Http\Middleware\EnsureOrgBelongs::class,
];
```

---

**Continued in next section** (Livewire components, services, etc.)

This document is extensive. The next section will cover Livewire components, services, testing, and advanced configurations.
