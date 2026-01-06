# 03 - ATTENDANCE TRACKING SYSTEM

## Overview

Core attendance module with:
1. **Self check-in / Manual admin check-in**
2. **Status tracking** (Present / Absent / Late / Excused)
3. **Grace period** (5-15 min configurable for late)
4. **Time windows** (attendance session rules)
5. **Anti-fraud logging** (IP, timestamps, duplicate detection)
6. **One check-in per session** (prevent duplicates)

---

## Attendance States

```
User in Group → Attendance Window Opens
    ↓
[Time: window_start to window_end + grace_period]
    ↓
Check-in Actions:
  • Before window: Marked as "early" (converted to "present")
  • At window start: Marked as "present"
  • Within grace period after window: Marked as "late"
  • After grace period: "absent" (auto-assigned)
  • Manual admin check-in: Any status override
    ↓
After window closes: Any unchecked user → "absent"
```

---

## Model: Attendance

**File** (`app/Models/Attendance.php`):

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Attendance extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'group_id',
        'user_id',
        'attendance_rule_id',
        'status',
        'checked_in_at',
        'checked_out_at',
        'check_in_type',
        'marked_date',
        'ip_address',
        'user_agent',
        'notes',
    ];

    protected $casts = [
        'checked_in_at' => 'datetime',
        'checked_out_at' => 'datetime',
        'marked_date' => 'date',
    ];

    // Relationships
    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function rule()
    {
        return $this->belongsTo(AttendanceRule::class, 'attendance_rule_id');
    }

    public function logs()
    {
        return $this->hasMany(AttendanceLog::class);
    }

    // Scopes
    public function scopeForOrg($query, $org_id)
    {
        return $query->where('organization_id', $org_id);
    }

    public function scopeForDate($query, $date)
    {
        return $query->whereDate('marked_date', $date);
    }

    public function scopeForGroup($query, $group_id)
    {
        return $query->where('group_id', $group_id);
    }

    public function scopePresent($query)
    {
        return $query->whereIn('status', ['present', 'late']);
    }

    public function scopeAbsent($query)
    {
        return $query->where('status', 'absent');
    }

    // Helpers
    public function isLate(): bool
    {
        return $this->status === 'late';
    }

    public function isPresent(): bool
    {
        return in_array($this->status, ['present', 'late']);
    }
}
```

---

## Model: AttendanceRule

**File** (`app/Models/AttendanceRule.php`):

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceRule extends Model
{
    protected $fillable = [
        'organization_id',
        'name',
        'starts_at',
        'ends_at',
        'grace_period_minutes',
        'require_checkin',
        'require_checkout',
        'allow_self_checkin',
        'is_active',
        'day_of_week',
        'created_by',
    ];

    protected $casts = [
        'starts_at' => 'datetime:H:i',
        'ends_at' => 'datetime:H:i',
        'day_of_week' => 'array', // JSON: ["Monday", "Wednesday", ...]
        'is_active' => 'boolean',
    ];

    // Relationships
    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    // Helpers
    public function isActiveForToday(): bool
    {
        $today = strtolower(now()->format('l')); // e.g., "monday"
        return $this->is_active && in_array($today, array_map('strtolower', $this->day_of_week ?? []));
    }

    public function isWithinWindow($time = null): bool
    {
        $time = $time ?? now();
        return $time->between(
            $time->copy()->setTimeFromTimeString($this->starts_at),
            $time->copy()->setTimeFromTimeString($this->ends_at)
        );
    }

    public function getGracePeriodEnd()
    {
        $end = now()->setTimeFromTimeString($this->ends_at);
        return $end->addMinutes($this->grace_period_minutes);
    }

    public function determineStatus($check_in_time): string
    {
        $window_start = now()->setTimeFromTimeString($this->starts_at);
        $window_end = now()->setTimeFromTimeString($this->ends_at);
        $grace_end = $window_end->copy()->addMinutes($this->grace_period_minutes);

        if ($check_in_time <= $window_end) {
            return 'present';
        } elseif ($check_in_time <= $grace_end) {
            return 'late';
        }

        return 'absent';
    }
}
```

---

## Service: AttendanceService

**File** (`app/Services/AttendanceService.php`):

```php
<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceRule;
use App\Models\AttendanceLog;
use App\Models\User;
use App\Models\Group;
use App\Models\Organization;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class AttendanceService
{
    /**
     * Self check-in by user
     */
    public function checkIn(
        User $user,
        Group $group,
        Organization $org,
        AttendanceRule $rule
    ): Attendance {
        // Verify user is in group
        if (!$user->belongsToGroup($group)) {
            throw new \Exception('User not in this group');
        }

        // Check for duplicate (one per session per day)
        $existing = Attendance::where([
            ['user_id', $user->id],
            ['group_id', $group->id],
            ['marked_date', today()],
        ])->first();

        if ($existing) {
            // Log duplicate attempt
            $this->logAttendance($existing, 'duplicate_attempt', 'Duplicate check-in attempt');
            throw new \Exception('Already checked in for today');
        }

        // Determine status based on time
        $status = $rule->determineStatus(now());

        // Create attendance record
        $attendance = Attendance::create([
            'organization_id' => $org->id,
            'group_id' => $group->id,
            'user_id' => $user->id,
            'attendance_rule_id' => $rule->id,
            'status' => $status,
            'checked_in_at' => now(),
            'check_in_type' => 'self',
            'marked_date' => today(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        // Log check-in
        $this->logAttendance($attendance, 'checkin', "User checked in as {$status}");

        // Check for location/device anomalies
        $this->detectAnomalies($attendance);

        return $attendance;
    }

    /**
     * Admin manually marks attendance
     */
    public function manualCheckIn(
        User $admin,
        User $user,
        Group $group,
        Organization $org,
        string $status,
        string $notes = null
    ): Attendance {
        // Verify admin permission
        if (!$admin->isAdminOf($org)) {
            throw new \Exception('Unauthorized');
        }

        // Check for existing attendance
        $attendance = Attendance::where([
            ['user_id', $user->id],
            ['group_id', $group->id],
            ['marked_date', today()],
        ])->first();

        if ($attendance) {
            // Update existing
            $attendance->update([
                'status' => $status,
                'check_in_type' => 'admin',
                'notes' => $notes,
            ]);
        } else {
            // Create new
            $attendance = Attendance::create([
                'organization_id' => $org->id,
                'group_id' => $group->id,
                'user_id' => $user->id,
                'status' => $status,
                'check_in_type' => 'admin',
                'marked_date' => today(),
                'ip_address' => request()->ip(),
                'notes' => $notes,
            ]);
        }

        // Log admin action
        $this->logAttendance($attendance, 'manual_edit', "Admin ({$admin->name}) marked as {$status}");

        return $attendance;
    }

    /**
     * Auto-mark absent for unchecked users after session ends
     */
    public function markAbsentAfterSessionEnd(Group $group, AttendanceRule $rule, $date = null)
    {
        $date = $date ?? today();
        
        // Get grace period end time
        $grace_end = now()->setTimeFromTimeString($rule->ends_at)
            ->addMinutes($rule->grace_period_minutes);

        // Only proceed if grace period has ended
        if (now() < $grace_end) {
            return;
        }

        // Get all active members
        $members = $group->members()
            ->where('group_members.is_active', 1)
            ->pluck('users.id');

        // Find members with NO attendance record for this date
        $unmarked = $members->filter(function ($user_id) use ($group, $date) {
            return !Attendance::where([
                ['user_id', $user_id],
                ['group_id', $group->id],
                ['marked_date', $date],
            ])->exists();
        });

        // Auto-create absent records
        foreach ($unmarked as $user_id) {
            $user = User::find($user_id);
            Attendance::create([
                'organization_id' => $group->organization_id,
                'group_id' => $group->id,
                'user_id' => $user_id,
                'status' => 'absent',
                'marked_date' => $date,
                'check_in_type' => 'system',
                'notes' => 'Auto-marked absent after session end',
            ]);

            $this->logAttendance(
                Attendance::where([
                    ['user_id', $user_id],
                    ['group_id', $group->id],
                    ['marked_date', $date],
                ])->first(),
                'system_auto',
                'System auto-marked as absent'
            );
        }
    }

    /**
     * Log attendance action (audit trail + anti-fraud)
     */
    public function logAttendance(
        Attendance $attendance,
        string $event_type,
        string $message,
        $metadata = null
    ): AttendanceLog {
        return AttendanceLog::create([
            'attendance_id' => $attendance->id,
            'organization_id' => $attendance->organization_id,
            'user_id' => $attendance->user_id,
            'event_type' => $event_type,
            'message' => $message,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'metadata' => $metadata ? json_encode($metadata) : null,
        ]);
    }

    /**
     * Detect anomalies: duplicate IPs, location mismatch, etc.
     */
    public function detectAnomalies(Attendance $attendance)
    {
        $org_id = $attendance->organization_id;
        $user_id = $attendance->user_id;
        $current_ip = $attendance->ip_address;

        // Check for same IP used by different users within 5 minutes
        $recent_other_users = Attendance::where([
            ['organization_id', $org_id],
            ['ip_address', $current_ip],
        ])
            ->where('user_id', '!=', $user_id)
            ->whereDate('checked_in_at', today())
            ->whereBetween('checked_in_at', [
                now()->subMinutes(5),
                now(),
            ])
            ->count();

        if ($recent_other_users > 0) {
            $this->logAttendance(
                $attendance,
                'duplicate_ip_detection',
                "Warning: Same IP used by {$recent_other_users} other user(s) in last 5 min"
            );
        }

        // Check for impossible geolocation (e.g., checked in from 2 countries in 10 min)
        // [Implement if adding geolocation service]
    }
}
```

---

## Livewire Component: Check-In Form

**File** (`app/Livewire/Attendance/CheckInForm.php`):

```php
<?php

namespace App\Livewire\Attendance;

use Livewire\Component;
use App\Models\Group;
use App\Models\AttendanceRule;
use App\Services\AttendanceService;

class CheckInForm extends Component
{
    public $organization;
    public $selectedGroup = null;
    public $selectedRule = null;
    public $groups = [];
    public $rules = [];
    public $status = '';
    public $message = '';
    public $checked_in = false;

    public function mount($org)
    {
        $this->organization = $org;
        $this->loadGroups();
    }

    public function loadGroups()
    {
        $this->groups = auth()->user()
            ->groups()
            ->where('groups.organization_id', $this->organization->id)
            ->where('is_active', 1)
            ->get();
    }

    public function updatedSelectedGroup($value)
    {
        if ($value) {
            $this->rules = AttendanceRule::where([
                ['organization_id', $this->organization->id],
                ['is_active', 1],
            ])->get();
        }
    }

    public function checkIn()
    {
        if (!$this->selectedGroup || !$this->selectedRule) {
            $this->addError('group', 'Please select group and rule');
            return;
        }

        try {
            $service = new AttendanceService();
            $group = Group::find($this->selectedGroup);
            $rule = AttendanceRule::find($this->selectedRule);

            $attendance = $service->checkIn(
                auth()->user(),
                $group,
                $this->organization,
                $rule
            );

            $this->status = $attendance->status;
            $this->message = "Checked in successfully as {$this->status}";
            $this->checked_in = true;

            // Reset form after 3 seconds
            $this->dispatch('checked-in');

        } catch (\Exception $e) {
            $this->addError('checkin', $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.attendance.check-in-form');
    }
}
```

**Blade View** (`resources/views/livewire/attendance/check-in-form.blade.php`):

```blade
<div class="check-in-form p-6 bg-white rounded-lg shadow">
    <h3 class="text-2xl font-bold mb-6">Check In</h3>

    @if ($checked_in)
        <div class="p-4 bg-green-100 border border-green-400 rounded mb-4">
            <p class="text-green-800">
                ✓ {{ $message }}
            </p>
            <p class="text-sm text-green-700 mt-2">Status: <strong>{{ strtoupper($status) }}</strong></p>
        </div>
    @else
        <form wire:submit.prevent="checkIn">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Select Group / Class
                </label>
                <select 
                    wire:model.live="selectedGroup"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg"
                    required
                >
                    <option value="">-- Choose Group --</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}">{{ $group->name }}</option>
                    @endforeach
                </select>
                @error('group') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
            </div>

            @if ($selectedGroup && count($rules) > 0)
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Select Session
                    </label>
                    <select 
                        wire:model="selectedRule"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg"
                        required
                    >
                        <option value="">-- Choose Session --</option>
                        @foreach ($rules as $rule)
                            <option value="{{ $rule->id }}">
                                {{ $rule->name }} ({{ substr($rule->starts_at, 0, 5) }} - {{ substr($rule->ends_at, 0, 5) }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <button 
                type="submit"
                class="w-full bg-blue-600 text-white font-bold py-2 rounded-lg hover:bg-blue-700"
            >
                Check In
            </button>

            @error('checkin') 
                <div class="mt-4 p-3 bg-red-100 border border-red-400 rounded text-red-700">
                    {{ $message }}
                </div>
            @enderror
        </form>
    @endif
</div>
```

---

## Livewire Component: Admin Manual Check-In

**File** (`app/Livewire/Attendance/AdminCheckIn.php`):

```php
<?php

namespace App\Livewire\Attendance;

use Livewire\Component;
use App\Models\User;
use App\Models\Group;
use App\Services\AttendanceService;

class AdminCheckIn extends Component
{
    public $organization;
    public $selectedUser = null;
    public $selectedGroup = null;
    public $selectedStatus = 'present';
    public $notes = '';
    public $users = [];
    public $groups = [];
    public $message = '';
    public $messageType = '';

    public function mount($org)
    {
        $this->organization = $org;
        $this->loadUsers();
        $this->loadGroups();
    }

    public function loadUsers()
    {
        $this->users = User::whereHas('organizations', function ($q) {
            $q->where('organizations.id', $this->organization->id);
        })->get();
    }

    public function loadGroups()
    {
        $this->groups = Group::where('organization_id', $this->organization->id)
            ->where('is_active', 1)
            ->get();
    }

    public function submit()
    {
        $this->validate([
            'selectedUser' => 'required',
            'selectedGroup' => 'required',
            'selectedStatus' => 'required|in:present,absent,late,excused',
        ]);

        try {
            $service = new AttendanceService();
            $user = User::find($this->selectedUser);
            $group = Group::find($this->selectedGroup);

            $service->manualCheckIn(
                auth()->user(),
                $user,
                $group,
                $this->organization,
                $this->selectedStatus,
                $this->notes
            );

            $this->message = "✓ Marked {$user->name} as {$this->selectedStatus}";
            $this->messageType = 'success';
            $this->reset(['selectedUser', 'selectedGroup', 'selectedStatus', 'notes']);

        } catch (\Exception $e) {
            $this->message = $e->getMessage();
            $this->messageType = 'error';
        }
    }

    public function render()
    {
        return view('livewire.attendance.admin-check-in');
    }
}
```

---

## Testing

**File** (`tests/Feature/AttendanceTest.php`):

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Organization;
use App\Models\Group;
use App\Models\AttendanceRule;
use App\Services\AttendanceService;
use Tests\TestCase;
use Carbon\Carbon;

class AttendanceTest extends TestCase
{
    private $user;
    private $org;
    private $group;
    private $rule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->org = Organization::factory()->create();
        $this->group = Group::factory()->create(['organization_id' => $this->org->id]);
        
        $this->rule = AttendanceRule::factory()->create([
            'organization_id' => $this->org->id,
            'starts_at' => '08:00:00',
            'ends_at' => '12:00:00',
            'grace_period_minutes' => 15,
        ]);

        $this->user->organizations()->attach($this->org, ['role' => 'member']);
        $this->user->groups()->attach($this->group);
    }

    public function test_user_can_check_in()
    {
        $service = new AttendanceService();
        $attendance = $service->checkIn($this->user, $this->group, $this->org, $this->rule);

        $this->assertNotNull($attendance);
        $this->assertEquals('present', $attendance->status);
        $this->assertDatabaseHas('attendance', [
            'user_id' => $this->user->id,
            'group_id' => $this->group->id,
        ]);
    }

    public function test_duplicate_check_in_prevented()
    {
        $service = new AttendanceService();
        $service->checkIn($this->user, $this->group, $this->org, $this->rule);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Already checked in');

        $service->checkIn($this->user, $this->group, $this->org, $this->rule);
    }

    public function test_late_status_after_grace_period()
    {
        // Mock current time to be within grace period
        Carbon::setTestNow(Carbon::createFromTime(12, 10)); // 12:10 (10 min after 12:00)

        $service = new AttendanceService();
        $attendance = $service->checkIn($this->user, $this->group, $this->org, $this->rule);

        $this->assertEquals('late', $attendance->status);
    }
}
```

---

**Next**: See 04-GROUPS-MANAGEMENT.md for group/class management.
