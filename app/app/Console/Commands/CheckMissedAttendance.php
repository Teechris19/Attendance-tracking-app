<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CheckMissedAttendance extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:check-missed-attendance';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check for users who haven\'t marked attendance and notify admins';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $organizations = \App\Models\Organization::active()->get();

        foreach ($organizations as $organization) {
            $this->checkOrganization($organization);
        }

        $this->info('Missed attendance check completed.');
    }

    private function checkOrganization($organization)
    {
        // Get all active users in the organization
        $activeUsers = $organization->users()->wherePivot('is_active', 1)->get();

        $missedUsers = [];

        foreach ($activeUsers as $user) {
            // Check if user has marked attendance for today
            $hasAttendance = \App\Models\Attendance::where([
                ['user_id', $user->id],
                ['organization_id', $organization->id],
                ['marked_date', today()],
            ])->exists();

            if (!$hasAttendance) {
                $missedUsers[] = $user;
            }
        }

        if (!empty($missedUsers)) {
            // Get admin users
            $admins = $organization->users()
                ->wherePivot('role', 'admin')
                ->wherePivot('is_active', 1)
                ->get();

            // Notify admins
            foreach ($admins as $admin) {
                $admin->notify(new \App\Notifications\MissedAttendanceNotification(collect($missedUsers), $organization));
            }
        }
    }
}
