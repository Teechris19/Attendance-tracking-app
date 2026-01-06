# 06 - ANTI-FRAUD & DATA INTEGRITY

## Overview

Core data integrity and anti-fraud module:
1. **Duplicate Prevention** (One check-in per session)
2. **Timestamp + IP Logging** (Full audit trail)
3. **Duplicate Detection** (Same IP, multiple users)
4. **Location Anomaly Flags** (Optional: IP geolocation)
5. **Manual Edit Audit Trail** (Who changed what, when)
6. **Rate Limiting** (Prevent brute-force check-ins)

---

## Model: AttendanceLog

**File** (`app/Models/AttendanceLog.php`):

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceLog extends Model
{
    protected $fillable = [
        'attendance_id',
        'organization_id',
        'user_id',
        'event_type',
        'message',
        'ip_address',
        'user_agent',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'json',
        'created_at' => 'datetime',
    ];

    public const EVENT_TYPES = [
        'checkin' => 'User checked in',
        'checkout' => 'User checked out',
        'manual_edit' => 'Admin manually edited attendance',
        'duplicate_attempt' => 'Duplicate check-in prevented',
        'location_mismatch' => 'Location anomaly detected',
        'ip_anomaly' => 'IP sharing detected',
        'system_auto' => 'System auto-action',
    ];

    // Relationships
    public function attendance()
    {
        return $this->belongsTo(Attendance::class);
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeForOrg($query, $org_id)
    {
        return $query->where('organization_id', $org_id);
    }

    public function scopeOfType($query, $type)
    {
        return $query->where('event_type', $type);
    }

    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    // Helpers
    public function getEventLabel(): string
    {
        return self::EVENT_TYPES[$this->event_type] ?? $this->event_type;
    }

    public function isFraudAlert(): bool
    {
        return in_array($this->event_type, [
            'duplicate_attempt',
            'location_mismatch',
            'ip_anomaly',
        ]);
    }
}
```

---

## Middleware: Rate Limiting

**File** (`app/Http/Middleware/ThrottleCheckIn.php`):

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;

class ThrottleCheckIn
{
    protected $limiter;

    public function __construct(RateLimiter $limiter)
    {
        $this->limiter = $limiter;
    }

    public function handle(Request $request, Closure $next)
    {
        // Rate limit: 5 check-in attempts per user per minute
        $key = "checkin_" . auth()->id();
        $maxAttempts = 5;
        $decayMinutes = 1;

        if ($this->limiter->tooManyAttempts($key, $maxAttempts)) {
            return response()->json([
                'message' => 'Too many check-in attempts. Please wait before trying again.',
            ], 429);
        }

        $this->limiter->hit($key, $decayMinutes * 60);

        return $next($request);
    }
}
```

**Register in** `app/Http/Kernel.php`:

```php
protected $routeMiddleware = [
    // ... other middleware
    'throttle.checkin' => \App\Http\Middleware\ThrottleCheckIn::class,
];
```

---

## Service: FraudDetectionService

**File** (`app/Services/FraudDetectionService.php`):

```php
<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\Organization;
use Carbon\Carbon;

class FraudDetectionService
{
    /**
     * Check for duplicate check-in (same user, group, date)
     */
    public function isDuplicate(
        $user_id,
        $group_id,
        $date
    ): bool {
        return Attendance::where([
            ['user_id', $user_id],
            ['group_id', $group_id],
            ['marked_date', $date],
        ])->exists();
    }

    /**
     * Detect same IP used by multiple users in short time
     */
    public function detectIPSharing(
        Organization $org,
        string $ip,
        $exclude_user_id = null
    ): array {
        $query = Attendance::where('organization_id', $org->id)
            ->where('ip_address', $ip)
            ->whereDate('checked_in_at', today())
            ->where('checked_in_at', '>=', now()->subMinutes(5));

        if ($exclude_user_id) {
            $query->where('user_id', '!=', $exclude_user_id);
        }

        $conflicting = $query->distinct('user_id')
            ->get(['user_id', 'checked_in_at', 'ip_address']);

        return $conflicting->toArray();
    }

    /**
     * Detect rapid successive check-ins from same IP
     * (Indicator of someone checking in for multiple people quickly)
     */
    public function detectRapidCheckins(
        Organization $org,
        string $ip,
        int $threshold = 3,
        int $window_minutes = 5
    ): bool {
        $count = Attendance::where('organization_id', $org->id)
            ->where('ip_address', $ip)
            ->where('checked_in_at', '>=', now()->subMinutes($window_minutes))
            ->count();

        return $count >= $threshold;
    }

    /**
     * Detect location anomalies (requires geolocation service)
     * Simplified version: flag if user has checked in from
     * vastly different locations (>100km) in <30 minutes
     */
    public function detectLocationAnomaly(
        $user_id,
        Organization $org,
        string $current_ip
    ): array {
        // Get user's last check-in location
        $last_checkin = Attendance::where([
            ['user_id', $user_id],
            ['organization_id', $org->id],
        ])
            ->latest('checked_in_at')
            ->first();

        if (!$last_checkin || !$last_checkin->ip_address) {
            return [];
        }

        // Compare IPs (simple: if different, flag)
        if ($last_checkin->ip_address !== $current_ip) {
            $time_diff = now()->diffInMinutes($last_checkin->checked_in_at);

            // If different IP within 10 minutes, flag as anomaly
            if ($time_diff < 10) {
                return [
                    'anomaly_detected' => true,
                    'type' => 'rapid_location_change',
                    'last_ip' => $last_checkin->ip_address,
                    'current_ip' => $current_ip,
                    'time_diff_minutes' => $time_diff,
                ];
            }
        }

        return [];
    }

    /**
     * Log a fraud/anomaly event
     */
    public function logAnomaly(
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
            'ip_address' => $attendance->ip_address,
            'user_agent' => $attendance->user_agent,
            'metadata' => $metadata ? json_encode($metadata) : null,
        ]);
    }

    /**
     * Get fraud alerts for organization
     */
    public function getFraudAlerts(Organization $org, $days = 7): Collection
    {
        return AttendanceLog::forOrg($org->id)
            ->where('created_at', '>=', now()->subDays($days))
            ->whereIn('event_type', [
                'duplicate_attempt',
                'location_mismatch',
                'ip_anomaly',
            ])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get audit trail for specific attendance record
     */
    public function getAuditTrail(Attendance $attendance): Collection
    {
        return $attendance->logs()
            ->orderBy('created_at', 'desc')
            ->get();
    }
}
```

---

## Enhanced AttendanceService (with Anti-Fraud)

**Update in** `app/Services/AttendanceService.php`:

```php
<?php

// Add to checkIn() method:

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

    $fraud_service = new FraudDetectionService();
    $today = today();
    $current_ip = request()->ip();

    // CHECK 1: Duplicate prevention
    if ($fraud_service->isDuplicate($user->id, $group->id, $today)) {
        $this->logAttendance(
            null, 
            'duplicate_attempt',
            "Duplicate check-in prevented for {$user->name}"
        );
        throw new \Exception('Already checked in for today');
    }

    // CHECK 2: IP sharing detection
    $ip_sharing = $fraud_service->detectIPSharing($org, $current_ip, $user->id);
    if (count($ip_sharing) > 0) {
        $this->logAttendance(
            null,
            'ip_anomaly',
            "Same IP used by " . count($ip_sharing) . " other user(s)",
            ['conflicting_users' => $ip_sharing]
        );
    }

    // CHECK 3: Rapid check-ins
    $rapid_checkins = $fraud_service->detectRapidCheckins($org, $current_ip, 3, 5);
    if ($rapid_checkins) {
        $this->logAttendance(
            null,
            'ip_anomaly',
            "Rapid check-ins detected from this IP"
        );
    }

    // CHECK 4: Location anomaly
    $location_anomaly = $fraud_service->detectLocationAnomaly($user->id, $org, $current_ip);
    if (!empty($location_anomaly)) {
        // Log but allow check-in (just flag it)
        $this->logAttendance(
            null,
            'location_mismatch',
            "User location changed rapidly",
            $location_anomaly
        );
    }

    // Proceed with check-in
    $status = $rule->determineStatus(now());

    $attendance = Attendance::create([
        'organization_id' => $org->id,
        'group_id' => $group->id,
        'user_id' => $user->id,
        'attendance_rule_id' => $rule->id,
        'status' => $status,
        'checked_in_at' => now(),
        'check_in_type' => 'self',
        'marked_date' => $today,
        'ip_address' => $current_ip,
        'user_agent' => request()->userAgent(),
    ]);

    // Log successful check-in
    $this->logAttendance($attendance, 'checkin', "User checked in as {$status}");

    return $attendance;
}
```

---

## Livewire Component: Fraud Alerts Dashboard

**File** (`app/Livewire/Security/FraudAlerts.php`):

```php
<?php

namespace App\Livewire\Security;

use Livewire\Component;
use Livewire\WithPagination;
use App\Services\FraudDetectionService;

class FraudAlerts extends Component
{
    use WithPagination;

    public $organization;
    public $alerts = [];
    public $filterType = '';

    public function mount($org)
    {
        $this->organization = $org;
        $this->loadAlerts();
    }

    public function loadAlerts()
    {
        $service = new FraudDetectionService();
        $all_alerts = $service->getFraudAlerts($this->organization, 30);

        if ($this->filterType) {
            $all_alerts = $all_alerts->where('event_type', $this->filterType);
        }

        $this->alerts = $all_alerts->paginate(15);
    }

    public function updatedFilterType()
    {
        $this->resetPage();
        $this->loadAlerts();
    }

    public function render()
    {
        return view('livewire.security.fraud-alerts');
    }
}
```

**Blade View** (`resources/views/livewire/security/fraud-alerts.blade.php`):

```blade
<div class="p-6">
    <h2 class="text-2xl font-bold mb-6">Security & Fraud Alerts</h2>

    <!-- Filter -->
    <div class="mb-6">
        <select 
            wire:model.live="filterType" 
            class="px-3 py-2 border rounded-lg"
        >
            <option value="">All Alerts</option>
            <option value="duplicate_attempt">Duplicate Attempts</option>
            <option value="ip_anomaly">IP Anomalies</option>
            <option value="location_mismatch">Location Mismatches</option>
        </select>
    </div>

    <!-- Alerts Table -->
    <div class="overflow-x-auto bg-white rounded-lg shadow">
        <table class="w-full">
            <thead class="bg-red-50 border-b">
                <tr>
                    <th class="px-6 py-3 text-left">Date</th>
                    <th class="px-6 py-3 text-left">User</th>
                    <th class="px-6 py-3 text-left">Alert Type</th>
                    <th class="px-6 py-3 text-left">Message</th>
                    <th class="px-6 py-3 text-left">IP Address</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($alerts as $alert)
                    <tr class="border-b hover:bg-red-50">
                        <td class="px-6 py-3 text-sm text-gray-600">
                            {{ $alert->created_at->format('M d, H:i') }}
                        </td>
                        <td class="px-6 py-3 font-semibold">
                            {{ $alert->user->name }}
                        </td>
                        <td class="px-6 py-3">
                            <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-xs font-bold">
                                {{ strtoupper(str_replace('_', ' ', $alert->event_type)) }}
                            </span>
                        </td>
                        <td class="px-6 py-3 text-sm">
                            {{ $alert->message }}
                        </td>
                        <td class="px-6 py-3 font-mono text-sm">
                            {{ $alert->ip_address }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                            No alerts found
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-6">
        {{ $alerts->links() }}
    </div>
</div>
```

---

## Livewire Component: Audit Trail

**File** (`app/Livewire/Security/AuditTrail.php`):

```php
<?php

namespace App\Livewire\Security;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\AttendanceLog;

class AuditTrail extends Component
{
    use WithPagination;

    public $organization;
    public $filterUser = '';
    public $filterType = '';
    public $startDate;
    public $endDate;

    public function mount($org)
    {
        $this->organization = $org;
        $this->startDate = today()->subDays(30)->format('Y-m-d');
        $this->endDate = today()->format('Y-m-d');
    }

    public function getLogs()
    {
        $query = AttendanceLog::forOrg($this->organization->id)
            ->with('user', 'attendance');

        if ($this->filterUser) {
            $query->where('user_id', $this->filterUser);
        }

        if ($this->filterType) {
            $query->ofType($this->filterType);
        }

        if ($this->startDate) {
            $query->where('created_at', '>=', $this->startDate);
        }

        if ($this->endDate) {
            $query->where('created_at', '<=', $this->endDate . ' 23:59:59');
        }

        return $query->orderBy('created_at', 'desc')->paginate(20);
    }

    public function render()
    {
        return view('livewire.security.audit-trail', [
            'logs' => $this->getLogs(),
        ]);
    }
}
```

---

## Database Indexes for Performance

**Add to migration** (`database/migrations/xxxx_create_attendance_logs_table.php`):

```php
// For fast fraud queries
$table->index(['organization_id', 'event_type', 'created_at']);
$table->index(['ip_address', 'created_at']);
$table->index(['user_id', 'event_type']);
```

---

## Testing

**File** (`tests/Feature/FraudDetectionTest.php`):

```php
<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Services\FraudDetectionService;
use Tests\TestCase;

class FraudDetectionTest extends TestCase
{
    public function test_duplicate_detection()
    {
        $user = User::factory()->create();
        $org = Organization::factory()->create();
        $group = Group::factory()->create(['organization_id' => $org->id]);

        // First check-in
        Attendance::factory()->create([
            'user_id' => $user->id,
            'group_id' => $group->id,
            'marked_date' => today(),
        ]);

        // Try duplicate
        $service = new FraudDetectionService();
        $is_dup = $service->isDuplicate($user->id, $group->id, today());

        $this->assertTrue($is_dup);
    }

    public function test_ip_sharing_detection()
    {
        $org = Organization::factory()->create();
        $shared_ip = '192.168.1.1';

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $group = Group::factory()->create(['organization_id' => $org->id]);

        // Both users check in from same IP
        Attendance::factory()->create([
            'user_id' => $user1->id,
            'group_id' => $group->id,
            'ip_address' => $shared_ip,
            'checked_in_at' => now()->subMinutes(2),
        ]);

        Attendance::factory()->create([
            'user_id' => $user2->id,
            'group_id' => $group->id,
            'ip_address' => $shared_ip,
            'checked_in_at' => now(),
        ]);

        $service = new FraudDetectionService();
        $conflicts = $service->detectIPSharing($org, $shared_ip, $user2->id);

        $this->assertCount(1, $conflicts);
        $this->assertEquals($user1->id, $conflicts[0]['user_id']);
    }
}
```

---

**Next**: See 07-EXPORTS-IMPORTS.md for data export/import features.
