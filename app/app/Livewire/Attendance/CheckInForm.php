<?php

namespace App\Livewire\Attendance;

use Livewire\Component;
use App\Models\Group;
use App\Models\Attendance;
use App\Models\AttendanceRule;
use App\Services\AttendanceService;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class CheckInForm extends Component
{
    public $organization;
    public $selectedGroup = null;
    public $groups = [];
    public $members = [];
    public $memberStatuses = [];
    public $memberReasons = [];
    public $memberLateTimes = [];
    public $memberOtherReasons = [];
    public $message = '';
    public $submitted = false;

    public function mount($org)
    {
        $this->organization = $org;
        $this->loadGroups();
    }

    public function loadGroups()
    {
        $user = User::find(Auth::id());
        $this->groups = $user->groups()
            ->where('groups.organization_id', $this->organization->id)
            ->where('groups.is_active', 1)
            ->get();
    }

    public function updatedSelectedGroup($value)
    {
        if ($value) {
            $group = Group::find($value);
            $this->members = $group->members()->get();
            $this->memberStatuses = array_fill_keys($this->members->pluck('id')->toArray(), 'present');
            $this->memberReasons = [];
            $this->memberLateTimes = [];
            $this->memberOtherReasons = [];
        } else {
            $this->members = [];
            $this->memberStatuses = [];
            $this->memberReasons = [];
            $this->memberLateTimes = [];
            $this->memberOtherReasons = [];
        }
    }

    public function submitAttendance()
    {
        if (!$this->selectedGroup) {
            $this->addError('group', 'Please select a group');
            return;
        }

        if (empty($this->members)) {
            $this->addError('members', 'No members in this group');
            return;
        }

        // Validate required fields
        foreach ($this->members as $member) {
            $memberId = $member->id;
            $status = $this->memberStatuses[$memberId] ?? 'present';

            if ($status === 'late') {
                if (empty($this->memberLateTimes[$memberId])) {
                    $this->addError("time_{$memberId}", "Late time is required for {$member->name}");
                    return;
                }
                if (empty($this->memberReasons[$memberId])) {
                    $this->addError("reason_{$memberId}", "Reason is required for {$member->name}");
                    return;
                }
            } elseif ($status === 'early') {
                if (empty($this->memberLateTimes[$memberId])) {
                    $this->addError("time_{$memberId}", "Arrival time is required for {$member->name}");
                    return;
                }
            } elseif (in_array($status, ['absent', 'excused'])) {
                if (empty($this->memberReasons[$memberId])) {
                    $this->addError("reason_{$memberId}", "Reason is required for {$member->name}");
                    return;
                }
            }
        }

        try {
            $group = Group::find($this->selectedGroup);

            foreach ($this->members as $member) {
                $memberId = $member->id;
                $status = $this->memberStatuses[$memberId] ?? 'present';
                $reason = $this->memberReasons[$memberId] ?? null;
                $lateTime = $this->memberLateTimes[$memberId] ?? null;
                $otherReason = $this->memberOtherReasons[$memberId] ?? null;

                if ($reason === 'other' && $otherReason) {
                    $reason = $otherReason;
                }

                // Build notes
                $notes = null;
                if ($status === 'late') {
                    $notes = "Late at {$lateTime}: {$reason}";
                } elseif ($status === 'early') {
                    $notes = "Early arrival at {$lateTime}";
                } elseif (in_array($status, ['absent', 'excused'])) {
                    $notes = ucfirst($status) . ": {$reason}";
                }

                // Check if already marked today
                $existing = Attendance::where([
                    ['user_id', $memberId],
                    ['group_id', $group->id],
                    ['marked_date', today()],
                ])->first();

                if ($existing) {
                    $existing->update([
                        'status' => $status,
                        'notes' => $notes,
                        'checked_in_at' => in_array($status, ['present', 'early', 'late']) ? now() : null,
                    ]);
                } else {
                    Attendance::create([
                        'organization_id' => $this->organization->id,
                        'group_id' => $group->id,
                        'user_id' => $memberId,
                        'status' => $status,
                        'checked_in_at' => in_array($status, ['present', 'early', 'late']) ? now() : null,
                        'check_in_type' => 'admin',
                        'marked_date' => today(),
                        'ip_address' => request()->ip(),
                        'user_agent' => request()->userAgent(),
                        'notes' => $notes,
                    ]);
                }
            }

            $this->message = "Attendance submitted successfully for {$group->name}";
            $this->submitted = true;

            // Emit event to refresh attendance table
            $this->dispatch('attendanceUpdated');

            // Reset after 3 seconds
            $this->dispatch('attendance-submitted');

        } catch (\Exception $e) {
            $this->addError('submit', $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.attendance.check-in-form');
    }
}