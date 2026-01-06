<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MissedAttendanceNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $missedUsers;
    public $organization;

    /**
     * Create a new notification instance.
     */
    public function __construct($missedUsers, $organization)
    {
        $this->missedUsers = $missedUsers;
        $this->organization = $organization;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $userList = $this->missedUsers->map(function($user) {
            return "- {$user->name} ({$user->email})";
        })->join("\n");

        return (new MailMessage)
            ->subject("Missed Attendance Alert - {$this->organization->name}")
            ->line("The following users have not marked their attendance for today:")
            ->line($userList)
            ->action('View Attendance', route('org.attendance.index', $this->organization->slug))
            ->line('Please follow up with these users.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
