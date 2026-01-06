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
        return $this->hasMany(\App\Models\Attendance::class);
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