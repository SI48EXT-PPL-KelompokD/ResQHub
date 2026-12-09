<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskReport extends Model
{
    protected $fillable = [
        'task_assignment_id',
        'type',
        'lat',
        'lng',
        'note',
        'photo_path',
        'confirmed_at',
    ];

    protected $casts = [
        'confirmed_at' => 'datetime',
        'lat' => 'float',
        'lng' => 'float',
    ];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(TaskAssignment::class, 'task_assignment_id');
    }

    public function isConfirmed(): bool
    {
        return $this->confirmed_at !== null;
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'checkin' => 'Check-in',
            'progres' => 'Progres',
            'selesai' => 'Selesai',
            default => ucfirst((string) $this->type),
        };
    }

    /**
     * Jarak laporan dari titik tugas dalam meter (null bila koordinat tidak lengkap).
     */
    public function distanceFromTaskMeters(): ?float
    {
        $task = $this->assignment?->volunteerTask;

        if (! $task || $this->lat === null || $this->lng === null || $task->lat === null || $task->lng === null) {
            return null;
        }

        $earth = 6371000;
        $deltaLat = deg2rad((float) $task->lat - (float) $this->lat);
        $deltaLng = deg2rad((float) $task->lng - (float) $this->lng);

        $a = sin($deltaLat / 2) ** 2
            + cos(deg2rad((float) $this->lat)) * cos(deg2rad((float) $task->lat)) * sin($deltaLng / 2) ** 2;

        return round(2 * $earth * asin(min(1, sqrt($a))), 0);
    }
}
