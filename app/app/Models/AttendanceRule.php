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