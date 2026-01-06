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
        ?AttendanceRule $rule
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
        $status = $rule ? $rule->determineStatus(now()) : 'present';

        // Create attendance record
        $attendance = Attendance::create([
            'organization_id' => $org->id,
            'group_id' => $group->id,
            'user_id' => $user->id,
            'attendance_rule_id' => $rule ? $rule->id : null,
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