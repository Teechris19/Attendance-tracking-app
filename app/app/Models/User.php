<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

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
