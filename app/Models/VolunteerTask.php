<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class VolunteerTask extends Model
{
    protected $table = 'volunteer_tasks';

    protected $fillable = [
        'disaster_event_id',
        'shelter_id',
        'sos_request_id',
        'skill_id',
        'title',
        'description',
        'lat',
        'lng',
        'quota',
        'start_at',
        'end_at',
        'status',
        'cancel_reason',
        'created_by',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (VolunteerTask $task): void {
            if ($task->status === 'dibatalkan' && trim((string) $task->cancel_reason) === '') {
                throw new InvalidArgumentException('Alasan pembatalan tugas wajib diisi.');
            }

            if (! $task->exists || ! $task->isDirty('status')) {
                return;
            }

            $previous = (string) $task->getOriginal('status');

            if (in_array($previous, ['dibatalkan', 'selesai'], true)) {
                throw new InvalidArgumentException('Tugas yang sudah dibatalkan atau selesai tidak dapat diaktifkan kembali.');
            }

            if ($task->status === 'dibatalkan' && $previous !== 'terbuka') {
                throw new InvalidArgumentException('Hanya tugas yang belum berjalan yang dapat dibatalkan.');
            }
        });
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TaskAssignment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeOngoing($query)
    {
        return $query->whereIn('status', ['terbuka', 'berjalan']);
    }
}
