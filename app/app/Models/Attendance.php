<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Attendance extends Model
{
    use SoftDeletes;

    protected $table = 'attendance';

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