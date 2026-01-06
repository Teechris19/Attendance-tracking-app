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
        return $this->hasMany(\App\Models\Group::class);
    }

    public function attendances()
    {
        return $this->hasMany(\App\Models\Attendance::class);
    }

    public function attendanceRules()
    {
        return $this->hasMany(\App\Models\AttendanceRule::class);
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