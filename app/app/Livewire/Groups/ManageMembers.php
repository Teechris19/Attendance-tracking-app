<?php

namespace App\Livewire\Groups;

use Livewire\Component;
use App\Models\Group;
use App\Models\User;
use App\Models\GroupMember;

class ManageMembers extends Component
{
    public $group;
    public $members = [];
    public $availableUsers = [];
    public $selectedUserId = '';
    public $showAddModal = false;

    protected $listeners = [
        'memberAdded' => 'refreshMembers',
        'memberRemoved' => 'refreshMembers',
    ];

    public function mount($group)
    {
        $this->group = $group;
        $this->refreshMembers();
        $this->loadAvailableUsers();
    }

    public function refreshMembers()
    {
        $this->members = $this->group->members()
            ->withPivot('enrolled_at', 'unenrolled_at')
            ->get();
    }

    public function loadAvailableUsers()
    {
        // Get users in the organization but not in this group
        $memberIds = $this->group->members()->pluck('users.id');
        $this->availableUsers = User::whereHas('organizations', function($query) {
            $query->where('organizations.id', $this->group->organization_id);
        })->whereNotIn('id', $memberIds)->get();
    }

    public function openAddModal()
    {
        $this->selectedUserId = '';
        $this->showAddModal = true;
    }

    public function addMember()
    {
        if (!$this->selectedUserId) return;

        // Check if already a member
        $existing = GroupMember::where('group_id', $this->group->id)
            ->where('user_id', $this->selectedUserId)
            ->first();

        if ($existing) {
            if (!$existing->is_active) {
                // Re-enroll
                $existing->update([
                    'is_active' => true,
                    'enrolled_at' => now(),
                    'unenrolled_at' => null,
                ]);
            } else {
                session()->flash('error', 'User is already a member of this group.');
                return;
            }
        } else {
            GroupMember::create([
                'group_id' => $this->group->id,
                'user_id' => $this->selectedUserId,
                'is_active' => true,
                'enrolled_at' => now(),
            ]);
        }

        $this->showAddModal = false;
        $this->selectedUserId = '';
        $this->loadAvailableUsers();
        $this->dispatch('memberAdded');
        session()->flash('message', 'Member added successfully.');
    }

    public function removeMember($userId)
    {
        $member = GroupMember::where('group_id', $this->group->id)
            ->where('user_id', $userId)
            ->first();

        if ($member) {
            $member->update([
                'is_active' => false,
                'unenrolled_at' => now(),
            ]);

            $this->loadAvailableUsers();
            $this->dispatch('memberRemoved');
            session()->flash('message', 'Member removed successfully.');
        }
    }

    public function render()
    {
        return view('livewire.groups.manage-members');
    }
}