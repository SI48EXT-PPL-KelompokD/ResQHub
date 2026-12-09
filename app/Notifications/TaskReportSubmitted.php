<?php

namespace App\Notifications;

use App\Models\TaskReport;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TaskReportSubmitted extends Notification
{
    use Queueable;

    public function __construct(public TaskReport $report) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $assignment = $this->report->assignment;
        $task = $assignment?->volunteerTask;
        $volunteer = $assignment?->volunteerProfile?->user;

        $typeLabel = match ($this->report->type) {
            'checkin' => 'Check-in',
            'progres' => 'Progres',
            'selesai' => 'Selesai',
            default => ucfirst((string) $this->report->type),
        };

        return [
            'type' => 'task_report',
            'task_id' => $task?->id,
            'title' => $task?->title,
            'report_type' => $this->report->type,
            'message' => ($volunteer?->name ?? 'Relawan')
                .' mengirim laporan '.$typeLabel
                .' untuk tugas "'.($task?->title ?? '-').'".',
        ];
    }
}
