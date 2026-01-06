# 05 - DASHBOARD & REPORTING

## Overview

Core analytics and reporting module:
1. **Organization Dashboard** (Quick overview)
2. **Group Dashboard** (Specific class/department stats)
3. **Attendance Reports** (Filtered by date, group, user)
4. **Absentee Ranking** (Identify patterns)
5. **Individual History** (User attendance record)
6. **Real-time Charts** (Livewire + Chart.js)

---

## Service: ReportService

**File** (`app/Services/ReportService.php`):

```php
<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Group;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * Get org-wide dashboard stats
     */
    public function getOrgDashboard(Organization $org, $date = null): array
    {
        $date = $date ?? today();

        $total_groups = Group::forOrg($org->id)->where('is_active', 1)->count();
        $total_users = $org->users()->count();

        $total_present = Attendance::where('organization_id', $org->id)
            ->whereDate('marked_date', $date)
            ->whereIn('status', ['present', 'late'])
            ->count();

        $total_absent = Attendance::where('organization_id', $org->id)
            ->whereDate('marked_date', $date)
            ->where('status', 'absent')
            ->count();

        $total_late = Attendance::where('organization_id', $org->id)
            ->whereDate('marked_date', $date)
            ->where('status', 'late')
            ->count();

        return [
            'date' => $date,
            'total_groups' => $total_groups,
            'total_users' => $total_users,
            'total_present' => $total_present,
            'total_absent' => $total_absent,
            'total_late' => $total_late,
            'attendance_percentage' => $total_users > 0 ? round(($total_present / $total_users) * 100, 2) : 0,
        ];
    }

    /**
     * Get group dashboard stats
     */
    public function getGroupDashboard(Group $group, $date = null): array
    {
        $date = $date ?? today();
        $service = new GroupService();
        $stats = $service->getStats($group, $date);

        return array_merge($stats, [
            'group_id' => $group->id,
            'group_name' => $group->name,
            'date' => $date,
        ]);
    }

    /**
     * Get top absentees in organization
     */
    public function getAbsenteeRanking(Organization $org, $days = 30): Collection
    {
        $cutoff_date = today()->subDays($days);

        return User::whereHas('organizations', function ($q) use ($org) {
            $q->where('organizations.id', $org->id);
        })
            ->withCount([
                'attendances' => function ($q) use ($cutoff_date) {
                    $q->where('status', 'absent')
                        ->where('marked_date', '>=', $cutoff_date);
                },
            ])
            ->having('attendances_count', '>', 0)
            ->orderBy('attendances_count', 'desc')
            ->take(10)
            ->get(['id', 'name', 'email', 'attendances_count']);
    }

    /**
     * Get user attendance history
     */
    public function getUserHistory(User $user, Organization $org, $limit = 30): Collection
    {
        return Attendance::where([
            ['user_id', $user->id],
            ['organization_id', $org->id],
        ])
            ->orderBy('marked_date', 'desc')
            ->limit($limit)
            ->get([
                'id',
                'group_id',
                'status',
                'marked_date',
                'checked_in_at',
                'check_in_type',
            ])
            ->load('group');
    }

    /**
     * Get attendance trends over time
     */
    public function getAttendanceTrends(Organization $org, $days = 30): array
    {
        $start_date = today()->subDays($days);
        $dates = [];
        $present = [];
        $absent = [];
        $late = [];

        for ($i = 0; $i < $days; $i++) {
            $date = $start_date->copy()->addDays($i);
            $dates[] = $date->format('M d');

            $day_stats = Attendance::where('organization_id', $org->id)
                ->whereDate('marked_date', $date)
                ->selectRaw('
                    SUM(CASE WHEN status = "present" THEN 1 ELSE 0 END) as present_count,
                    SUM(CASE WHEN status = "absent" THEN 1 ELSE 0 END) as absent_count,
                    SUM(CASE WHEN status = "late" THEN 1 ELSE 0 END) as late_count
                ')
                ->first();

            $present[] = $day_stats->present_count ?? 0;
            $absent[] = $day_stats->absent_count ?? 0;
            $late[] = $day_stats->late_count ?? 0;
        }

        return [
            'dates' => $dates,
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
        ];
    }

    /**
     * Get group attendance by member
     */
    public function getGroupMemberStats(Group $group, $date = null): Collection
    {
        $date = $date ?? today();

        return $group->members()
            ->withCount([
                'attendances' => function ($q) use ($date) {
                    $q->whereDate('marked_date', $date)
                        ->whereIn('status', ['present', 'late']);
                },
            ])
            ->with([
                'attendances' => function ($q) use ($date, $group) {
                    $q->where('group_id', $group->id)
                        ->whereDate('marked_date', $date);
                },
            ])
            ->get();
    }

    /**
     * Generate attendance summary for date range
     */
    public function getAttendanceSummary(
        Organization $org,
        $start_date,
        $end_date,
        $group_id = null
    ): array {
        $query = Attendance::where('organization_id', $org->id)
            ->whereBetween('marked_date', [$start_date, $end_date]);

        if ($group_id) {
            $query->where('group_id', $group_id);
        }

        $stats = $query->selectRaw('
            status,
            COUNT(*) as count,
            COUNT(DISTINCT user_id) as unique_users
        ')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        return [
            'date_range' => "{$start_date} to {$end_date}",
            'present' => $stats['present']->count ?? 0,
            'absent' => $stats['absent']->count ?? 0,
            'late' => $stats['late']->count ?? 0,
            'excused' => $stats['excused']->count ?? 0,
        ];
    }
}
```

---

## Livewire Component: Organization Dashboard

**File** (`app/Livewire/Dashboard/OrgDashboard.php`):

```php
<?php

namespace App\Livewire\Dashboard;

use Livewire\Component;
use App\Services\ReportService;

class OrgDashboard extends Component
{
    public $organization;
    public $selectedDate;
    public $dashboard = [];
    public $absentees = [];
    public $trends = [];

    public function mount($org)
    {
        $this->organization = $org;
        $this->selectedDate = today();
        $this->loadData();
    }

    public function updatedSelectedDate()
    {
        $this->loadData();
    }

    public function loadData()
    {
        $service = new ReportService();
        $this->dashboard = $service->getOrgDashboard($this->organization, $this->selectedDate);
        $this->absentees = $service->getAbsenteeRanking($this->organization);
        $this->trends = $service->getAttendanceTrends($this->organization, 30);
    }

    public function render()
    {
        return view('livewire.dashboard.org-dashboard');
    }
}
```

**Blade View** (`resources/views/livewire/dashboard/org-dashboard.blade.php`):

```blade
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold">Attendance Dashboard</h1>
        <input 
            type="date" 
            wire:model.live="selectedDate" 
            class="px-3 py-2 border rounded-lg"
        >
    </div>

    <!-- Key Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
        <div class="bg-white p-6 rounded-lg shadow">
            <div class="text-sm text-gray-500">Total Groups</div>
            <div class="text-3xl font-bold text-blue-600">{{ $dashboard['total_groups'] }}</div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow">
            <div class="text-sm text-gray-500">Total Users</div>
            <div class="text-3xl font-bold text-purple-600">{{ $dashboard['total_users'] }}</div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow">
            <div class="text-sm text-gray-500">Present</div>
            <div class="text-3xl font-bold text-green-600">{{ $dashboard['total_present'] }}</div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow">
            <div class="text-sm text-gray-500">Absent</div>
            <div class="text-3xl font-bold text-red-600">{{ $dashboard['total_absent'] }}</div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow">
            <div class="text-sm text-gray-500">Late</div>
            <div class="text-3xl font-bold text-yellow-600">{{ $dashboard['total_late'] }}</div>
        </div>
    </div>

    <!-- Attendance Percentage -->
    <div class="bg-white p-6 rounded-lg shadow mb-6">
        <h2 class="text-xl font-bold mb-4">Overall Attendance Rate</h2>
        <div class="flex items-center space-x-4">
            <div class="w-full bg-gray-200 rounded-full h-4">
                <div 
                    class="bg-green-600 h-4 rounded-full" 
                    style="width: {{ $dashboard['attendance_percentage'] }}%"
                ></div>
            </div>
            <span class="text-2xl font-bold text-green-600">{{ $dashboard['attendance_percentage'] }}%</span>
        </div>
    </div>

    <!-- Trends Chart -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Line Chart: Attendance Trends -->
        <div class="bg-white p-6 rounded-lg shadow">
            <h2 class="text-xl font-bold mb-4">30-Day Trends</h2>
            <canvas id="trendsChart"></canvas>
        </div>

        <!-- Top Absentees -->
        <div class="bg-white p-6 rounded-lg shadow">
            <h2 class="text-xl font-bold mb-4">Top Absentees (Last 30 Days)</h2>
            <div class="space-y-3">
                @forelse ($absentees as $user)
                    <div class="flex justify-between items-center border-b pb-3">
                        <div>
                            <p class="font-semibold">{{ $user->name }}</p>
                            <p class="text-sm text-gray-500">{{ $user->email }}</p>
                        </div>
                        <span class="bg-red-100 text-red-800 px-3 py-1 rounded-full font-bold">
                            {{ $user->attendances_count }}
                        </span>
                    </div>
                @empty
                    <p class="text-gray-500 text-center">No absences recorded</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Script for Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const ctx = document.getElementById('trendsChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: @json($trends['dates']),
                datasets: [
                    {
                        label: 'Present',
                        data: @json($trends['present']),
                        borderColor: '#10B981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        tension: 0.4,
                    },
                    {
                        label: 'Absent',
                        data: @json($trends['absent']),
                        borderColor: '#EF4444',
                        backgroundColor: 'rgba(239, 68, 68, 0.1)',
                        tension: 0.4,
                    },
                    {
                        label: 'Late',
                        data: @json($trends['late']),
                        borderColor: '#FBBF24',
                        backgroundColor: 'rgba(251, 191, 36, 0.1)',
                        tension: 0.4,
                    },
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                    }
                }
            }
        });
    </script>
</div>
```

---

## Livewire Component: Group Dashboard

**File** (`app/Livewire/Dashboard/GroupDashboard.php`):

```php
<?php

namespace App\Livewire\Dashboard;

use Livewire\Component;
use App\Models\Group;
use App\Services\ReportService;

class GroupDashboard extends Component
{
    public $organization;
    public $group;
    public $selectedDate;
    public $stats = [];
    public $memberStats = [];

    public function mount($org, $group)
    {
        $this->organization = $org;
        $this->group = $group;
        $this->selectedDate = today();
        $this->loadData();
    }

    public function updatedSelectedDate()
    {
        $this->loadData();
    }

    public function loadData()
    {
        $service = new ReportService();
        $this->stats = $service->getGroupDashboard($this->group, $this->selectedDate);
        $this->memberStats = $service->getGroupMemberStats($this->group, $this->selectedDate);
    }

    public function render()
    {
        return view('livewire.dashboard.group-dashboard');
    }
}
```

**Blade View** (`resources/views/livewire/dashboard/group-dashboard.blade.php`):

```blade
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold">{{ $group->name }} - Attendance</h1>
        <input 
            type="date" 
            wire:model.live="selectedDate" 
            class="px-3 py-2 border rounded-lg"
        >
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
        <div class="bg-white p-4 rounded-lg shadow text-center">
            <div class="text-sm text-gray-500">Total Members</div>
            <div class="text-2xl font-bold">{{ $stats['total_members'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow text-center">
            <div class="text-sm text-gray-500">Present</div>
            <div class="text-2xl font-bold text-green-600">{{ $stats['present'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow text-center">
            <div class="text-sm text-gray-500">Absent</div>
            <div class="text-2xl font-bold text-red-600">{{ $stats['absent'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow text-center">
            <div class="text-sm text-gray-500">Late</div>
            <div class="text-2xl font-bold text-yellow-600">{{ $stats['late'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow text-center">
            <div class="text-sm text-gray-500">Attendance</div>
            <div class="text-2xl font-bold text-blue-600">{{ $stats['attendance_percentage'] }}%</div>
        </div>
    </div>

    <!-- Member Attendance Table -->
    <div class="bg-white p-6 rounded-lg shadow">
        <h2 class="text-xl font-bold mb-4">Member Attendance</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-100 border-b">
                    <tr>
                        <th class="px-4 py-2 text-left">Name</th>
                        <th class="px-4 py-2 text-center">Status</th>
                        <th class="px-4 py-2 text-center">Check-In Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($memberStats as $member)
                        @php
                            $attendance = $member->attendances->first();
                        @endphp
                        <tr class="border-b hover:bg-gray-50">
                            <td class="px-4 py-3 font-semibold">{{ $member->name }}</td>
                            <td class="px-4 py-3 text-center">
                                @if ($attendance)
                                    <span class="px-3 py-1 rounded-full text-white text-xs font-bold
                                        @if ($attendance->status === 'present') bg-green-600
                                        @elseif ($attendance->status === 'late') bg-yellow-600
                                        @elseif ($attendance->status === 'absent') bg-red-600
                                        @else bg-gray-600
                                        @endif
                                    ">
                                        {{ strtoupper($attendance->status) }}
                                    </span>
                                @else
                                    <span class="px-3 py-1 rounded-full bg-gray-300 text-gray-700 text-xs">
                                        NO RECORD
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center text-gray-600">
                                @if ($attendance && $attendance->checked_in_at)
                                    {{ $attendance->checked_in_at->format('H:i') }}
                                @else
                                    --
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-8 text-center text-gray-500">
                                No members in this group
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
```

---

## Export Service

**File** (`app/Services/ExportService.php`):

```php
<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Group;
use App\Models\Attendance;
use Illuminate\Support\Collection;

class ExportService
{
    /**
     * Export attendance to CSV
     */
    public function toCsv(
        Organization $org,
        $start_date,
        $end_date,
        $group_id = null
    ): string {
        $query = Attendance::with('user', 'group')
            ->where('organization_id', $org->id)
            ->whereBetween('marked_date', [$start_date, $end_date]);

        if ($group_id) {
            $query->where('group_id', $group_id);
        }

        $attendances = $query->orderBy('marked_date', 'asc')
            ->orderBy('user_id', 'asc')
            ->get();

        $headers = ['Date', 'Name', 'Email', 'Group', 'Status', 'Check-In Time', 'Check-In Type'];

        $rows = $attendances->map(function ($a) {
            return [
                $a->marked_date->format('Y-m-d'),
                $a->user->name,
                $a->user->email,
                $a->group->name,
                strtoupper($a->status),
                $a->checked_in_at?->format('H:i:s') ?? '--',
                ucfirst($a->check_in_type),
            ];
        });

        $csv = implode(',', $headers) . "\n";
        foreach ($rows as $row) {
            $csv .= implode(',', array_map(function ($cell) {
                // Escape quotes in CSV
                return '"' . str_replace('"', '""', $cell) . '"';
            }, $row)) . "\n";
        }

        return $csv;
    }

    /**
     * Export to Excel (requires Laravel Excel)
     * composer require maatwebsite/excel
     */
    public function toExcel(
        Organization $org,
        $start_date,
        $end_date,
        $group_id = null
    ) {
        // Implementation requires maatwebsite/excel package
        // Create exportable class and return it
    }
}
```

---

## Routes for Reports

**File** (`routes/web.php` - append to org routes):

```php
// Reports
Route::group(['prefix' => 'reports'], function () {
    Route::get('/', [ReportController::class, 'index'])->name('org.reports.index');
    Route::get('export', [ReportController::class, 'export'])->name('org.reports.export');
    Route::post('export', [ReportController::class, 'doExport'])->name('org.reports.do-export');
    Route::get('user/{user}', [ReportController::class, 'userHistory'])->name('org.reports.user-history');
});
```

---

**Next**: See 06-ANTI-FRAUD-DATA-INTEGRITY.md for anti-fraud and logging features.
