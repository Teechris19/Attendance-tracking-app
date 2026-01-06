<?php

namespace App\Livewire\Attendance;

use Livewire\Component;
use App\Models\User;
use App\Models\Group;
use App\Services\AttendanceService;
use Illuminate\Support\Facades\Auth;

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
                User::find(Auth::id()),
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