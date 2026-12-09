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
        'photo_paths',
        'confirmed_at',
    ];

    protected $casts = [
        'confirmed_at' => 'datetime',
        'lat' => 'float',
        'lng' => 'float',
        'photo_paths' => 'array',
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
     * Daftar foto laporan. Data lama hanya menyimpan satu foto di photo_path.
     *
     * @return list<string>
     */
    public function photoPaths(): array
    {
        $paths = array_values(array_filter($this->photo_paths ?? []));

        if ($paths !== []) {
            return $paths;
        }

        return $this->photo_path ? [$this->photo_path] : [];
    }

    public function photoCount(): int
    {
        return count($this->photoPaths());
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
