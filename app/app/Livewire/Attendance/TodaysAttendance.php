<?php

namespace App\Livewire\Attendance;

use Livewire\Component;
use App\Models\Organization;
use App\Models\Attendance;

class TodaysAttendance extends Component
{
    public $organization;

    protected $listeners = ['attendanceUpdated' => '$refresh'];

    public function mount($org)
    {
        $this->organization = $org;
    }

    public function getTodaysAttendancesProperty()
    {
        return $this->organization->attendances()
            ->whereDate('marked_date', today())
            ->with(['user', 'group'])
            ->orderBy('checked_in_at', 'desc')
            ->get();
    }

    public function render()
    {
        return view('livewire.attendance.todays-attendance');
    }
}