<?php

namespace App\Models;

use App\Notifications\SosStatusUpdatedNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class SosRequest extends Model
{
    use HasFactory;

    public const STATUS_NEW = 'baru';

    public const STATUS_HANDLED = 'ditangani';

    public const STATUS_COMPLETED = 'selesai';

    public const STATUS_CANCELLED = 'dibatalkan';

    public const HELP_EVACUATION = 'evakuasi';

    public const HELP_MEDICAL = 'medis';

    public const HELP_FOOD = 'pangan';

    public const HELP_TYPES = [
        self::HELP_EVACUATION,
        self::HELP_MEDICAL,
        self::HELP_FOOD,
    ];

    protected $table = 'sos_requests';

    protected $fillable = [
        'requester_id',
        'disaster_event_id',
        'help_type',
        'people_count',
        'has_vulnerable',
        'lat',
        'lng',
        'phone_number',
        'note',
        'status',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'people_count' => 'integer',
            'has_vulnerable' => 'boolean',
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function disasterEvent(): BelongsTo
    {
        return $this->belongsTo(DisasterEvent::class);
    }

    /**
     * Tugas relawan yang dibuat koordinator sebagai tindak lanjut SOS ini.
     */
    public function volunteerTasks(): HasMany
    {
        return $this->hasMany(VolunteerTask::class);
    }

    /**
     * Label jenis bantuan untuk tampilan.
     *
     * @return array<string, string>
     */
    public static function helpTypeLabels(): array
    {
        return [
            self::HELP_EVACUATION => 'Evakuasi',
            self::HELP_MEDICAL => 'Medis',
            self::HELP_FOOD => 'Pangan/Air',
        ];
    }

    /**
     * Label status untuk tampilan.
     *
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_NEW => 'Baru',
            self::STATUS_HANDLED => 'Ditangani',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
        ];
    }

    public function getHelpTypeLabelAttribute(): string
    {
        return self::helpTypeLabels()[$this->help_type] ?? ucfirst((string) $this->help_type);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusLabels()[$this->status] ?? ucfirst((string) $this->status);
    }

    /**
     * SOS hanya boleh diubah atau dibatalkan pemohon selama masih berstatus Baru.
     */
    public function isNew(): bool
    {
        return $this->status === self::STATUS_NEW;
    }

    public function isHandled(): bool
    {
        return $this->status === self::STATUS_HANDLED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * SOS yang masih perlu ditindaklanjuti (Baru atau Ditangani).
     */
    public function isOpen(): bool
    {
        return in_array($this->status, [self::STATUS_NEW, self::STATUS_HANDLED], true);
    }

    /**
     * Status tujuan yang boleh dipilih koordinator dari status saat ini.
     * Baru → Ditangani/Selesai, Ditangani → Selesai; Selesai dan Dibatalkan sudah final.
     *
     * @return list<string>
     */
    public function nextStatusesForCoordinator(): array
    {
        return match ($this->status) {
            self::STATUS_NEW => [self::STATUS_HANDLED, self::STATUS_COMPLETED],
            self::STATUS_HANDLED => [self::STATUS_COMPLETED],
            default => [],
        };
    }

    public function transitionTo(string $status, User $actor): void
    {
        if (! in_array($status, $this->nextStatusesForCoordinator(), true)) {
            throw ValidationException::withMessages([
                'status' => 'Status SOS '.$this->status_label.' tidak dapat diubah menjadi '
                    .(self::statusLabels()[$status] ?? $status).'.',
            ]);
        }

        $previous = $this->status;
        $this->update(['status' => $status]);
        ActivityLog::record($actor->id, $this, 'sos_status_diubah', ['from' => $previous, 'to' => $status]);
        $this->requester?->notify(new SosStatusUpdatedNotification($this));
    }

    /**
     * AC 2: urutan daftar koordinator berdasarkan urgensi lalu waktu.
     * Baru → Ditangani → Selesai, ada kelompok rentan lebih dulu, Medis → Evakuasi → Pangan/Air,
     * jumlah orang terbanyak, lalu yang paling lama menunggu.
     */
    public function scopeOrderByUrgency($query)
    {
        return $query
            ->orderByRaw("CASE status WHEN 'baru' THEN 0 WHEN 'ditangani' THEN 1 WHEN 'selesai' THEN 2 ELSE 3 END")
            ->orderByDesc('has_vulnerable')
            ->orderByRaw("CASE help_type WHEN 'medis' THEN 0 WHEN 'evakuasi' THEN 1 ELSE 2 END")
            ->orderByDesc('people_count')
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /**
     * SOS yang menjadi tanggung jawab koordinator: kejadian yang posko-nya ia kelola,
     * SOS tanpa kejadian, atau kejadian yang belum memiliki posko (belum ada koordinator).
     * Harus sama dengan SosRequestPolicy::coordinates().
     */
    public function scopeForCoordinator(Builder $query, User $coordinator): Builder
    {
        if ($coordinator->isAdmin()) {
            return $query;
        }
        if (! $coordinator->isKoordinator()) {
            return $query->whereRaw('1 = 0');
        }

        $eventIds = $coordinator->managedShelters()->select('disaster_event_id');

        return $query->where(function ($q) use ($eventIds) {
            $q->whereNull('disaster_event_id')
                ->orWhereIn('disaster_event_id', $eventIds)
                ->orWhereNotIn('disaster_event_id', Shelter::query()->select('disaster_event_id'));
        });
    }

    public function scopeOwnedBy($query, int $userId)
    {
        return $query->where('requester_id', $userId);
    }

    public function scopeOpen($query)
    {
        return $query->whereIn('status', [self::STATUS_NEW, self::STATUS_HANDLED]);
    }

    /**
     * SOS yang dibatalkan tetap tersimpan untuk audit, tetapi tidak tampil di daftar koordinator.
     */
    public function scopeNotCancelled($query)
    {
        return $query->where('status', '!=', self::STATUS_CANCELLED);
    }
}
