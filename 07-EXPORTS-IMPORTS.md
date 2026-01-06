# 07 - EXPORTS & IMPORTS

## Overview

Data export/import module for seamless data access and integration:
1. **CSV Export** (All browsers, no dependencies)
2. **Excel Export** (Optional: via Laravel Excel)
3. **PDF Reports** (Optional: via DomPDF)
4. **Bulk CSV Import** (User/group imports)
5. **Filters** (By date range, group, status)
6. **Scheduled Exports** (Email reports)

---

## Service: ExportService

**File** (`app/Services/ExportService.php`):

```php
<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Attendance;
use Carbon\Carbon;

class ExportService
{
    /**
     * Export attendance to CSV
     * Returns raw CSV string
     */
    public function attendanceToCsv(
        Organization $org,
        Carbon $start_date,
        Carbon $end_date,
        $group_id = null,
        $status_filter = null
    ): string {
        $query = Attendance::with(['user', 'group', 'rule'])
            ->where('organization_id', $org->id)
            ->whereBetween('marked_date', [$start_date, $end_date]);

        if ($group_id) {
            $query->where('group_id', $group_id);
        }

        if ($status_filter && $status_filter !== 'all') {
            $query->where('status', $status_filter);
        }

        $attendances = $query->orderBy('marked_date', 'asc')
            ->orderBy('user_id', 'asc')
            ->get();

        // CSV Headers
        $headers = [
            'Date',
            'Name',
            'Email',
            'Group',
            'Status',
            'Check-In Time',
            'Check-In Type',
            'IP Address',
        ];

        // Build CSV
        $csv = $this->arrayToCsv($headers);

        foreach ($attendances as $record) {
            $row = [
                $record->marked_date->format('Y-m-d'),
                $record->user->name,
                $record->user->email,
                $record->group->name,
                strtoupper($record->status),
                $record->checked_in_at?->format('H:i:s') ?? '--',
                ucfirst(str_replace('_', ' ', $record->check_in_type)),
                $record->ip_address ?? '--',
            ];

            $csv .= $this->arrayToCsv($row);
        }

        return $csv;
    }

    /**
     * Export user roster with group assignments
     */
    public function userRosterToCsv(
        Organization $org,
        $group_id = null
    ): string {
        if ($group_id) {
            $users = \App\Models\Group::find($group_id)
                ->members()
                ->with('organizations')
                ->get();
        } else {
            $users = $org->users()
                ->with('organizations')
                ->get();
        }

        $headers = ['Name', 'Email', 'Role', 'Groups', 'Status'];
        $csv = $this->arrayToCsv($headers);

        foreach ($users as $user) {
            $user_org = $user->organizations()
                ->where('organizations.id', $org->id)
                ->first();

            $groups = $user->groups()
                ->where('organization_id', $org->id)
                ->pluck('name')
                ->join('; ');

            $row = [
                $user->name,
                $user->email,
                ucfirst($user_org->pivot->role ?? 'member'),
                $groups ?: '(Not in any group)',
                $user_org->pivot->is_active ? 'Active' : 'Inactive',
            ];

            $csv .= $this->arrayToCsv($row);
        }

        return $csv;
    }

    /**
     * Export group attendance summary
     */
    public function groupSummaryToCsv(
        Organization $org,
        Carbon $start_date,
        Carbon $end_date
    ): string {
        $groups = \App\Models\Group::where('organization_id', $org->id)
            ->where('is_active', 1)
            ->get();

        $headers = [
            'Group Name',
            'Total Members',
            'Days in Period',
            'Total Present',
            'Total Absent',
            'Total Late',
            'Avg Attendance %',
        ];

        $csv = $this->arrayToCsv($headers);

        $days_in_period = $start_date->diffInDays($end_date) + 1;

        foreach ($groups as $group) {
            $present = Attendance::where([
                ['group_id', $group->id],
                ['organization_id', $org->id],
            ])
                ->whereBetween('marked_date', [$start_date, $end_date])
                ->whereIn('status', ['present', 'late'])
                ->count();

            $absent = Attendance::where([
                ['group_id', $group->id],
                ['organization_id', $org->id],
            ])
                ->whereBetween('marked_date', [$start_date, $end_date])
                ->where('status', 'absent')
                ->count();

            $late = Attendance::where([
                ['group_id', $group->id],
                ['organization_id', $org->id],
            ])
                ->whereBetween('marked_date', [$start_date, $end_date])
                ->where('status', 'late')
                ->count();

            $total_members = $group->getMemberCount();
            $possible_records = $total_members * $days_in_period;
            $avg_attendance = $possible_records > 0 ? round(($present / $possible_records) * 100, 2) : 0;

            $row = [
                $group->name,
                $total_members,
                $days_in_period,
                $present,
                $absent,
                $late,
                $avg_attendance . '%',
            ];

            $csv .= $this->arrayToCsv($row);
        }

        return $csv;
    }

    /**
     * Export audit log (for compliance/security)
     */
    public function auditLogToCsv(
        Organization $org,
        Carbon $start_date,
        Carbon $end_date,
        $event_type = null
    ): string {
        $query = \App\Models\AttendanceLog::where('organization_id', $org->id)
            ->whereBetween('created_at', [$start_date, $end_date->endOfDay()]);

        if ($event_type) {
            $query->where('event_type', $event_type);
        }

        $logs = $query->with('user')
            ->orderBy('created_at', 'desc')
            ->get();

        $headers = [
            'Date & Time',
            'User',
            'Event Type',
            'Message',
            'IP Address',
            'User Agent',
        ];

        $csv = $this->arrayToCsv($headers);

        foreach ($logs as $log) {
            $row = [
                $log->created_at->format('Y-m-d H:i:s'),
                $log->user?->name ?? '--',
                strtoupper(str_replace('_', ' ', $log->event_type)),
                $log->message,
                $log->ip_address ?? '--',
                substr($log->user_agent ?? '', 0, 50),
            ];

            $csv .= $this->arrayToCsv($row);
        }

        return $csv;
    }

    /**
     * Helper: Convert array to CSV row
     */
    private function arrayToCsv(array $fields): string
    {
        $output = '';
        foreach ($fields as $field) {
            // Escape quotes and wrap in quotes
            $field = str_replace('"', '""', $field);
            $output .= '"' . $field . '",';
        }
        return rtrim($output, ',') . "\n";
    }
}
```

---

## Service: ImportService

**File** (`app/Services/ImportService.php`):

```php
<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ImportService
{
    /**
     * Import users from CSV
     * Format: name, email, password (optional)
     */
    public function importUsersFromCsv(
        Organization $org,
        string $csv_content,
        $role = 'member'
    ): array {
        $lines = array_filter(explode("\n", trim($csv_content)));
        array_shift($lines); // Remove header

        $imported = [];
        $failed = [];

        foreach ($lines as $line) {
            $fields = str_getcsv($line);
            
            if (count($fields) < 2) {
                $failed[] = ['line' => $line, 'reason' => 'Invalid format'];
                continue;
            }

            try {
                $name = trim($fields[0]);
                $email = trim($fields[1]);
                $password = trim($fields[2] ?? null);

                // Check if user exists
                $user = User::where('email', $email)->first();

                if (!$user) {
                    // Create new user
                    $user = User::create([
                        'name' => $name,
                        'email' => $email,
                        'password' => bcrypt($password ?? 'TempPassword123!'),
                        'email_verified_at' => now(), // Auto-verify on import
                    ]);
                }

                // Link to org if not already linked
                if (!$user->organizations()->where('organizations.id', $org->id)->exists()) {
                    $user->organizations()->attach($org, ['role' => $role]);
                }

                $imported[] = [
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ];

            } catch (\Exception $e) {
                $failed[] = [
                    'line' => $line,
                    'reason' => $e->getMessage(),
                ];
            }
        }

        return [
            'imported' => $imported,
            'failed' => $failed,
        ];
    }

    /**
     * Import group members from CSV
     * Format: user_email, group_name
     */
    public function importGroupMembersFromCsv(
        Organization $org,
        string $csv_content
    ): array {
        $lines = array_filter(explode("\n", trim($csv_content)));
        array_shift($lines); // Remove header

        $imported = [];
        $failed = [];

        foreach ($lines as $line) {
            $fields = str_getcsv($line);

            if (count($fields) < 2) {
                $failed[] = ['line' => $line, 'reason' => 'Invalid format'];
                continue;
            }

            try {
                $email = trim($fields[0]);
                $group_name = trim($fields[1]);

                // Find user
                $user = User::where('email', $email)->first();
                if (!$user) {
                    $failed[] = ['line' => $line, 'reason' => "User '{$email}' not found"];
                    continue;
                }

                // Find or create group
                $group = Group::where([
                    ['organization_id', $org->id],
                    ['name', $group_name],
                ])->first();

                if (!$group) {
                    $group = Group::create([
                        'organization_id' => $org->id,
                        'name' => $group_name,
                        'group_type' => 'class',
                        'created_by' => auth()->id(),
                    ]);
                }

                // Add user to group
                if (!$group->members()->where('users.id', $user->id)->exists()) {
                    $group->members()->attach($user->id, [
                        'enrolled_at' => now(),
                    ]);
                }

                $imported[] = [
                    'user' => $user->name,
                    'group' => $group->name,
                ];

            } catch (\Exception $e) {
                $failed[] = [
                    'line' => $line,
                    'reason' => $e->getMessage(),
                ];
            }
        }

        return [
            'imported' => $imported,
            'failed' => $failed,
        ];
    }

    /**
     * Import attendance records (for manual corrections)
     * Format: date, user_email, group_name, status
     */
    public function importAttendanceFromCsv(
        Organization $org,
        string $csv_content
    ): array {
        $lines = array_filter(explode("\n", trim($csv_content)));
        array_shift($lines); // Remove header

        $imported = [];
        $failed = [];

        foreach ($lines as $line) {
            $fields = str_getcsv($line);

            if (count($fields) < 4) {
                $failed[] = ['line' => $line, 'reason' => 'Invalid format'];
                continue;
            }

            try {
                $date = \Carbon\Carbon::createFromFormat('Y-m-d', trim($fields[0]));
                $email = trim($fields[1]);
                $group_name = trim($fields[2]);
                $status = strtolower(trim($fields[3]));

                // Validate status
                if (!in_array($status, ['present', 'absent', 'late', 'excused'])) {
                    throw new \Exception("Invalid status: {$status}");
                }

                // Find user
                $user = User::where('email', $email)->first();
                if (!$user) {
                    $failed[] = ['line' => $line, 'reason' => "User '{$email}' not found"];
                    continue;
                }

                // Find group
                $group = Group::where([
                    ['organization_id', $org->id],
                    ['name', $group_name],
                ])->first();

                if (!$group) {
                    $failed[] = ['line' => $line, 'reason' => "Group '{$group_name}' not found"];
                    continue;
                }

                // Create or update attendance
                $attendance = \App\Models\Attendance::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'group_id' => $group->id,
                        'marked_date' => $date,
                    ],
                    [
                        'organization_id' => $org->id,
                        'status' => $status,
                        'check_in_type' => 'manual_import',
                        'checked_in_at' => $date->setTime(9, 0),
                    ]
                );

                $imported[] = [
                    'date' => $date->format('Y-m-d'),
                    'user' => $user->name,
                    'group' => $group->name,
                    'status' => $status,
                ];

            } catch (\Exception $e) {
                $failed[] = [
                    'line' => $line,
                    'reason' => $e->getMessage(),
                ];
            }
        }

        return [
            'imported' => $imported,
            'failed' => $failed,
        ];
    }
}
```

---

## Livewire Component: Export Wizard

**File** (`app/Livewire/Reports/ExportWizard.php`):

```php
<?php

namespace App\Livewire\Reports;

use Livewire\Component;
use App\Models\Group;
use App\Services\ExportService;
use Carbon\Carbon;

class ExportWizard extends Component
{
    public $organization;
    public $step = 1;
    public $export_type = 'attendance'; // attendance, roster, summary, audit
    public $start_date;
    public $end_date;
    public $selected_group = null;
    public $status_filter = 'all';
    public $groups = [];
    public $download_ready = false;
    public $csv_data = '';

    public function mount($org)
    {
        $this->organization = $org;
        $this->start_date = today()->subDays(30)->format('Y-m-d');
        $this->end_date = today()->format('Y-m-d');
        $this->loadGroups();
    }

    public function loadGroups()
    {
        $this->groups = Group::where('organization_id', $this->organization->id)
            ->where('is_active', 1)
            ->pluck('name', 'id');
    }

    public function nextStep()
    {
        if ($this->step === 1) {
            $this->validate([
                'export_type' => 'required|in:attendance,roster,summary,audit',
            ]);
            $this->step = 2;
        } elseif ($this->step === 2) {
            $this->generateExport();
        }
    }

    public function previousStep()
    {
        if ($this->step > 1) {
            $this->step--;
        }
    }

    public function generateExport()
    {
        $this->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        try {
            $service = new ExportService();
            $start = Carbon::createFromFormat('Y-m-d', $this->start_date);
            $end = Carbon::createFromFormat('Y-m-d', $this->end_date);

            $this->csv_data = match ($this->export_type) {
                'attendance' => $service->attendanceToCsv(
                    $this->organization,
                    $start,
                    $end,
                    $this->selected_group,
                    $this->status_filter
                ),
                'roster' => $service->userRosterToCsv($this->organization, $this->selected_group),
                'summary' => $service->groupSummaryToCsv($this->organization, $start, $end),
                'audit' => $service->auditLogToCsv($this->organization, $start, $end),
                default => '',
            };

            $this->download_ready = true;
            $this->step = 3;

        } catch (\Exception $e) {
            $this->addError('export', $e->getMessage());
        }
    }

    public function downloadCsv()
    {
        $filename = $this->export_type . '_' . now()->format('Y-m-d_H-i-s') . '.csv';

        return response()->streamDownload(function () {
            echo $this->csv_data;
        }, $filename);
    }

    public function render()
    {
        return view('livewire.reports.export-wizard');
    }
}
```

**Blade View** (`resources/views/livewire/reports/export-wizard.blade.php`):

```blade
<div class="p-6 max-w-2xl">
    <h2 class="text-2xl font-bold mb-6">Export Data</h2>

    @if ($step === 1)
        <!-- Step 1: Select Export Type -->
        <div class="bg-white p-6 rounded-lg shadow">
            <h3 class="text-lg font-semibold mb-4">What would you like to export?</h3>
            
            <div class="space-y-3">
                <label class="flex items-center p-3 border rounded-lg cursor-pointer hover:bg-blue-50"
                    wire:click="$set('export_type', 'attendance')">
                    <input type="radio" name="export" value="attendance" wire:model="export_type" class="mr-3">
                    <div>
                        <p class="font-semibold">Attendance Records</p>
                        <p class="text-sm text-gray-600">Individual attendance log with check-in times</p>
                    </div>
                </label>

                <label class="flex items-center p-3 border rounded-lg cursor-pointer hover:bg-blue-50"
                    wire:click="$set('export_type', 'roster')">
                    <input type="radio" name="export" value="roster" wire:model="export_type" class="mr-3">
                    <div>
                        <p class="font-semibold">User Roster</p>
                        <p class="text-sm text-gray-600">List of all users and their group assignments</p>
                    </div>
                </label>

                <label class="flex items-center p-3 border rounded-lg cursor-pointer hover:bg-blue-50"
                    wire:click="$set('export_type', 'summary')">
                    <input type="radio" name="export" value="summary" wire:model="export_type" class="mr-3">
                    <div>
                        <p class="font-semibold">Attendance Summary</p>
                        <p class="text-sm text-gray-600">Summary by group with attendance percentages</p>
                    </div>
                </label>

                <label class="flex items-center p-3 border rounded-lg cursor-pointer hover:bg-blue-50"
                    wire:click="$set('export_type', 'audit')">
                    <input type="radio" name="export" value="audit" wire:model="export_type" class="mr-3">
                    <div>
                        <p class="font-semibold">Audit Log</p>
                        <p class="text-sm text-gray-600">Security & compliance audit trail</p>
                    </div>
                </label>
            </div>

            <button wire:click="nextStep" class="mt-6 w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700">
                Continue
            </button>
        </div>

    @elseif ($step === 2)
        <!-- Step 2: Configure Export -->
        <div class="bg-white p-6 rounded-lg shadow">
            <h3 class="text-lg font-semibold mb-4">Configure Export</h3>

            <div class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-2">Start Date</label>
                        <input type="date" wire:model="start_date" class="w-full px-3 py-2 border rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">End Date</label>
                        <input type="date" wire:model="end_date" class="w-full px-3 py-2 border rounded-lg">
                    </div>
                </div>

                @if ($export_type !== 'roster')
                    <div>
                        <label class="block text-sm font-medium mb-2">Group (Optional)</label>
                        <select wire:model="selected_group" class="w-full px-3 py-2 border rounded-lg">
                            <option value="">-- All Groups --</option>
                            @foreach ($groups as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if ($export_type === 'attendance')
                    <div>
                        <label class="block text-sm font-medium mb-2">Status Filter</label>
                        <select wire:model="status_filter" class="w-full px-3 py-2 border rounded-lg">
                            <option value="all">All Statuses</option>
                            <option value="present">Present Only</option>
                            <option value="absent">Absent Only</option>
                            <option value="late">Late Only</option>
                        </select>
                    </div>
                @endif
            </div>

            <div class="flex gap-3 mt-6">
                <button wire:click="previousStep" class="flex-1 bg-gray-400 text-white py-2 rounded-lg hover:bg-gray-500">
                    Back
                </button>
                <button wire:click="generateExport" class="flex-1 bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700">
                    Generate Export
                </button>
            </div>
        </div>

    @elseif ($step === 3)
        <!-- Step 3: Download -->
        <div class="bg-white p-6 rounded-lg shadow text-center">
            <div class="mb-4">
                <svg class="w-16 h-16 text-green-600 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
            </div>
            <h3 class="text-lg font-semibold mb-2">Export Ready!</h3>
            <p class="text-gray-600 mb-4">Your data is ready to download</p>
            
            <button wire:click="downloadCsv" class="w-full bg-green-600 text-white py-2 rounded-lg hover:bg-green-700 font-semibold">
                ⬇️ Download CSV
            </button>
        </div>
    @endif
</div>
```

---

## Livewire Component: Import Wizard

**File** (`app/Livewire/Admin/ImportWizard.php`):

```php
<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Services\ImportService;

class ImportWizard extends Component
{
    use WithFileUploads;

    public $organization;
    public $import_type = 'users'; // users, group_members, attendance
    public $csv_file;
    public $results = null;
    public $is_completed = false;

    public function mount($org)
    {
        $this->organization = $org;
    }

    public function import()
    {
        $this->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120', // 5MB
            'import_type' => 'required|in:users,group_members,attendance',
        ]);

        try {
            $csv_content = $this->csv_file->get();
            $service = new ImportService();

            $this->results = match ($this->import_type) {
                'users' => $service->importUsersFromCsv($this->organization, $csv_content),
                'group_members' => $service->importGroupMembersFromCsv($this->organization, $csv_content),
                'attendance' => $service->importAttendanceFromCsv($this->organization, $csv_content),
            };

            $this->is_completed = true;

        } catch (\Exception $e) {
            $this->addError('import', $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.admin.import-wizard');
    }
}
```

---

## Testing

**File** (`tests/Feature/ExportImportTest.php`):

```php
<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Services\ExportService;
use App\Services\ImportService;
use Tests\TestCase;

class ExportImportTest extends TestCase
{
    public function test_export_attendance_to_csv()
    {
        $org = Organization::factory()->create();
        // Create attendance records...

        $service = new ExportService();
        $csv = $service->attendanceToCsv(
            $org,
            today(),
            today()
        );

        $this->assertStringContainsString('Date', $csv);
        $this->assertStringContainsString('Name', $csv);
    }

    public function test_import_users_from_csv()
    {
        $org = Organization::factory()->create();
        $csv_content = <<<'CSV'
        name,email,password
        John Doe,john@example.com,password123
        Jane Smith,jane@example.com,password123
        CSV;

        $service = new ImportService();
        $result = $service->importUsersFromCsv($org, $csv_content);

        $this->assertEquals(2, count($result['imported']));
    }
}
```

---

**Next**: See 08-SAAS-FOUNDATION.md for subscription and pricing structure.
