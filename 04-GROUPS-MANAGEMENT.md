# 04 - GROUPS / CLASSES / DEPARTMENTS MANAGEMENT

## Overview

Core group management module:
1. **Create flexible groups** (Classes, Departments, Events, Teams)
2. **Assign users to multiple groups**
3. **Bulk member management**
4. **Group settings** (color, type, active/inactive)
5. **Member enrollment/unenrollment tracking**

---

## Model: Group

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

    // Relationships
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
            ->wherePivot('is_active', 1);
    }

    public function allMembers() // Including inactive
    {
        return $this->belongsToMany(User::class, 'group_members')
            ->withPivot('enrolled_at', 'unenrolled_at', 'is_active');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function rules()
    {
        return $this->belongsToMany(AttendanceRule::class, 'group_attendance_rules');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }

    public function scopeForOrg($query, $org_id)
    {
        return $query->where('organization_id', $org_id);
    }

    public function scopeOfType($query, $type)
    {
        return $query->where('group_type', $type);
    }

    // Helpers
    public function getMemberCount(): int
    {
        return $this->members()->count();
    }

    public function getPresentCount($date = null): int
    {
        $date = $date ?? today();
        return $this->attendances()
            ->whereDate('marked_date', $date)
            ->present()
            ->count();
    }

    public function getAbsentCount($date = null): int
    {
        $date = $date ?? today();
        return $this->attendances()
            ->whereDate('marked_date', $date)
            ->absent()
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

## Service: GroupService

**File** (`app/Services/GroupService.php`):

```php
<?php

namespace App\Services;

use App\Models\Group;
use App\Models\User;
use App\Models\Organization;

class GroupService
{
    /**
     * Create a new group
     */
    public function create(
        Organization $org,
        User $creator,
        array $data
    ): Group {
        return Group::create([
            'organization_id' => $org->id,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'group_type' => $data['group_type'] ?? 'class',
            'color' => $data['color'] ?? '#3B82F6', // Default blue
            'is_active' => true,
            'created_by' => $creator->id,
        ]);
    }

    /**
     * Update a group
     */
    public function update(Group $group, array $data): Group
    {
        $group->update([
            'name' => $data['name'] ?? $group->name,
            'description' => $data['description'] ?? $group->description,
            'group_type' => $data['group_type'] ?? $group->group_type,
            'color' => $data['color'] ?? $group->color,
            'is_active' => $data['is_active'] ?? $group->is_active,
        ]);

        return $group->refresh();
    }

    /**
     * Add users to group (bulk)
     */
    public function addMembers(Group $group, array $user_ids): array
    {
        $added = [];

        foreach ($user_ids as $user_id) {
            // Check if user already in group
            $existing = $group->allMembers()->where('users.id', $user_id)->first();

            if ($existing && $existing->pivot->is_active) {
                // Already active member
                continue;
            }

            if ($existing) {
                // Reactivate inactive member
                $group->members()->updateExistingPivot($user_id, [
                    'is_active' => 1,
                    'enrolled_at' => now(),
                    'unenrolled_at' => null,
                ]);
            } else {
                // New member
                $group->members()->attach($user_id, [
                    'enrolled_at' => now(),
                ]);
            }

            $added[] = User::find($user_id);
        }

        return $added;
    }

    /**
     * Remove users from group (soft remove)
     */
    public function removeMembers(Group $group, array $user_ids): void
    {
        foreach ($user_ids as $user_id) {
            $group->members()->updateExistingPivot($user_id, [
                'is_active' => 0,
                'unenrolled_at' => now(),
            ]);
        }
    }

    /**
     * Get group statistics
     */
    public function getStats(Group $group, $date = null): array
    {
        $date = $date ?? today();

        $total_members = $group->getMemberCount();
        $present = $group->getPresentCount($date);
        $absent = $group->getAbsentCount($date);
        $late = $group->attendances()
            ->whereDate('marked_date', $date)
            ->where('status', 'late')
            ->count();

        return [
            'total_members' => $total_members,
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'not_marked' => $total_members - ($present + $absent),
            'attendance_percentage' => $group->getAttendancePercentage($date),
        ];
    }

    /**
     * Bulk import members from CSV
     * Format: email, name (or user_id)
     */
    public function bulkImportMembers(Group $group, array $data): array
    {
        $imported = [];
        $failed = [];

        foreach ($data as $row) {
            try {
                // Try to find user by email
                $user = User::where('email', $row['email'] ?? $row['user_id'] ?? null)->first();

                if (!$user) {
                    $failed[] = ['row' => $row, 'reason' => 'User not found'];
                    continue;
                }

                $this->addMembers($group, [$user->id]);
                $imported[] = $user;

            } catch (\Exception $e) {
                $failed[] = ['row' => $row, 'reason' => $e->getMessage()];
            }
        }

        return [
            'imported' => $imported,
            'failed' => $failed,
        ];
    }

    /**
     * Delete a group (soft delete)
     */
    public function delete(Group $group): void
    {
        $group->delete();
    }

    /**
     * Restore a deleted group
     */
    public function restore(Group $group): void
    {
        $group->restore();
    }
}
```

---

## Livewire Component: Group List

**File** (`app/Livewire/Groups/GroupList.php`):

```php
<?php

namespace App\Livewire\Groups;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Group;

class GroupList extends Component
{
    use WithPagination;

    public $organization;
    public $searchTerm = '';
    public $filterType = '';
    public $sortBy = 'name';

    protected $queryString = ['searchTerm', 'filterType', 'sortBy'];

    public function mount($org)
    {
        $this->organization = $org;
    }

    public function deleteGroup($group_id)
    {
        $group = Group::find($group_id);
        
        if (!auth()->user()->isAdminOf($this->organization)) {
            $this->addError('delete', 'Unauthorized');
            return;
        }

        $group->delete();
        $this->dispatch('group-deleted');
    }

    public function activateGroup($group_id)
    {
        $group = Group::find($group_id);
        $group->update(['is_active' => 1]);
        $this->dispatch('group-activated');
    }

    public function deactivateGroup($group_id)
    {
        $group = Group::find($group_id);
        $group->update(['is_active' => 0]);
        $this->dispatch('group-deactivated');
    }

    public function getGroups()
    {
        $query = Group::forOrg($this->organization->id);

        if ($this->searchTerm) {
            $query->where('name', 'like', "%{$this->searchTerm}%");
        }

        if ($this->filterType) {
            $query->ofType($this->filterType);
        }

        return $query->orderBy($this->sortBy)->paginate(10);
    }

    public function render()
    {
        return view('livewire.groups.group-list', [
            'groups' => $this->getGroups(),
        ]);
    }
}
```

**Blade View** (`resources/views/livewire/groups/group-list.blade.php`):

```blade
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold">Groups / Classes</h2>
        <a href="{{ route('org.groups.create', ['org' => $organization->slug]) }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
            + New Group
        </a>
    </div>

    <!-- Filters -->
    <div class="mb-6 grid grid-cols-1 md:grid-cols-3 gap-4">
        <input 
            type="text" 
            wire:model.live="searchTerm" 
            placeholder="Search groups..." 
            class="px-3 py-2 border rounded-lg"
        >
        
        <select wire:model.live="filterType" class="px-3 py-2 border rounded-lg">
            <option value="">All Types</option>
            <option value="class">Class</option>
            <option value="department">Department</option>
            <option value="event">Event</option>
            <option value="team">Team</option>
        </select>

        <select wire:model.live="sortBy" class="px-3 py-2 border rounded-lg">
            <option value="name">Sort by Name</option>
            <option value="created_at">Sort by Created</option>
        </select>
    </div>

    <!-- Groups Table -->
    <div class="overflow-x-auto bg-white rounded-lg shadow">
        <table class="w-full">
            <thead class="bg-gray-100 border-b">
                <tr>
                    <th class="px-6 py-3 text-left">Name</th>
                    <th class="px-6 py-3 text-left">Type</th>
                    <th class="px-6 py-3 text-center">Members</th>
                    <th class="px-6 py-3 text-center">Today's Attendance</th>
                    <th class="px-6 py-3 text-left">Status</th>
                    <th class="px-6 py-3 text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($groups as $group)
                    <tr class="border-b hover:bg-gray-50">
                        <td class="px-6 py-4 font-semibold">
                            <span class="inline-block w-3 h-3 rounded-full mr-2" style="background-color: {{ $group->color }}"></span>
                            {{ $group->name }}
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <span class="px-3 py-1 bg-gray-200 rounded-full text-xs">
                                {{ ucfirst($group->group_type) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center font-semibold">
                            {{ $group->getMemberCount() }}
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="text-sm">
                                <span class="text-green-600">{{ $group->getPresentCount() }} Present</span> / 
                                <span class="text-red-600">{{ $group->getAbsentCount() }} Absent</span>
                            </div>
                            <div class="text-xs text-gray-500 mt-1">
                                {{ $group->getAttendancePercentage() }}%
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            @if ($group->is_active)
                                <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-xs">Active</span>
                            @else
                                <span class="px-3 py-1 bg-gray-100 text-gray-800 rounded-full text-xs">Inactive</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center space-x-2">
                            <a href="{{ route('org.groups.show', ['org' => $organization->slug, 'group' => $group->id]) }}" class="text-blue-600 hover:underline text-sm">
                                View
                            </a>
                            <a href="{{ route('org.groups.edit', ['org' => $organization->slug, 'group' => $group->id]) }}" class="text-green-600 hover:underline text-sm">
                                Edit
                            </a>
                            @if ($group->is_active)
                                <button wire:click="deactivateGroup({{ $group->id }})" class="text-orange-600 hover:underline text-sm">
                                    Deactivate
                                </button>
                            @else
                                <button wire:click="activateGroup({{ $group->id }})" class="text-blue-600 hover:underline text-sm">
                                    Activate
                                </button>
                            @endif
                            <button wire:click="deleteGroup({{ $group->id }})" wire:confirm="Are you sure?" class="text-red-600 hover:underline text-sm">
                                Delete
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                            No groups found. <a href="{{ route('org.groups.create', ['org' => $organization->slug]) }}" class="text-blue-600 hover:underline">Create one</a>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-6">
        {{ $groups->links() }}
    </div>
</div>
```

---

## Livewire Component: Create/Edit Group

**File** (`app/Livewire/Groups/GroupForm.php`):

```php
<?php

namespace App\Livewire\Groups;

use Livewire\Component;
use App\Models\Group;
use App\Services\GroupService;

class GroupForm extends Component
{
    public $organization;
    public $group;
    public $name = '';
    public $description = '';
    public $group_type = 'class';
    public $color = '#3B82F6';
    public $isEditing = false;

    public function mount($org, $group = null)
    {
        $this->organization = $org;

        if ($group) {
            $this->group = $group;
            $this->name = $group->name;
            $this->description = $group->description;
            $this->group_type = $group->group_type;
            $this->color = $group->color;
            $this->isEditing = true;
        }
    }

    public function submit()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'group_type' => 'required|in:class,department,event,team',
            'color' => 'required|regex:/^#[0-9A-F]{6}$/i',
        ]);

        $service = new GroupService();

        try {
            if ($this->isEditing) {
                $service->update($this->group, [
                    'name' => $this->name,
                    'description' => $this->description,
                    'group_type' => $this->group_type,
                    'color' => $this->color,
                ]);

                $this->dispatch('notify', message: 'Group updated successfully');
            } else {
                $service->create($this->organization, auth()->user(), [
                    'name' => $this->name,
                    'description' => $this->description,
                    'group_type' => $this->group_type,
                    'color' => $this->color,
                ]);

                $this->dispatch('notify', message: 'Group created successfully');
                $this->reset();
            }

            return redirect()->route('org.groups.index', ['org' => $this->organization->slug]);

        } catch (\Exception $e) {
            $this->addError('form', $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.groups.group-form');
    }
}
```

---

## Livewire Component: Manage Members

**File** (`app/Livewire/Groups/ManageMembers.php`):

```php
<?php

namespace App\Livewire\Groups;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Group;
use App\Models\User;
use App\Services\GroupService;

class ManageMembers extends Component
{
    use WithPagination;

    public $organization;
    public $group;
    public $searchTerm = '';
    public $selectedUsers = [];
    public $allUsers = [];

    public function mount($org, $group)
    {
        $this->organization = $org;
        $this->group = $group;
        $this->loadAvailableUsers();
    }

    public function loadAvailableUsers()
    {
        $this->allUsers = User::whereHas('organizations', function ($q) {
            $q->where('organizations.id', $this->organization->id);
        })->get();
    }

    public function addMembers()
    {
        if (empty($this->selectedUsers)) {
            $this->addError('members', 'Select at least one user');
            return;
        }

        $service = new GroupService();
        $service->addMembers($this->group, $this->selectedUsers);

        $this->dispatch('notify', message: 'Members added successfully');
        $this->selectedUsers = [];
    }

    public function removeMembers($user_ids)
    {
        $service = new GroupService();
        $service->removeMembers($this->group, $user_ids);
        $this->dispatch('notify', message: 'Members removed');
    }

    public function render()
    {
        $members = $this->group->allMembers()->paginate(10);
        
        return view('livewire.groups.manage-members', [
            'members' => $members,
        ]);
    }
}
```

---

## API Endpoint: Bulk Import (CSV)

**File** (`app/Http/Controllers/Api/GroupImportController.php`):

```php
<?php

namespace App\Http\Controllers\Api;

use App\Models\Group;
use App\Services\GroupService;
use Illuminate\Http\Request;

class GroupImportController
{
    public function importCsv(Request $request, $org_slug, $group_id)
    {
        $request->validate([
            'file' => 'required|csv|mimes:csv,txt',
        ]);

        $service = new GroupService();
        $group = Group::find($group_id);

        $rows = array_map('str_getcsv', file($request->file('file')));
        $header = array_shift($rows);

        $data = [];
        foreach ($rows as $row) {
            $data[] = array_combine($header, $row);
        }

        $result = $service->bulkImportMembers($group, $data);

        return response()->json([
            'imported' => count($result['imported']),
            'failed' => count($result['failed']),
            'details' => $result['failed'],
        ]);
    }
}
```

---

**Next**: See 05-DASHBOARD-REPORTING.md for dashboard and reporting features.
