<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EarlyWarning extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draf';

    public const STATUS_ACTIVE = 'aktif';

    public const STATUS_EXPIRED = 'kedaluwarsa';

    public const STATUS_REVOKED = 'dicabut';

    /**
     * Urutan tingkat peringatan dari terendah ke tertinggi.
     */
    public const LEVELS = ['waspada', 'siaga', 'awas'];

    protected $fillable = [
        'disaster_event_id',
        'issued_by',
        'title',
        'hazard_type',
        'level',
        'target_regencies',
        'center_lat',
        'center_lng',
        'radius_km',
        'instruction',
        'starts_at',
        'ends_at',
        'status',
        'revoke_reason',
    ];

    protected function casts(): array
    {
        return [
            'target_regencies' => 'array',
            'center_lat' => 'float',
            'center_lng' => 'float',
            'radius_km' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function disasterEvent(): BelongsTo
    {
        return $this->belongsTo(DisasterEvent::class);
    }

    public function updates(): HasMany
    {
        return $this->hasMany(WarningUpdate::class);
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Label status untuk tampilan admin.
     *
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_DRAFT => 'Draf',
            self::STATUS_ACTIVE => 'Aktif',
            self::STATUS_EXPIRED => 'Kedaluwarsa',
            self::STATUS_REVOKED => 'Dicabut',
        ];
    }

    public static function levelLabel(?string $level): string
    {
        return ucfirst((string) $level);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusLabels()[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getLevelLabelAttribute(): string
    {
        return self::levelLabel($this->level);
    }

    public function getHazardTypeLabelAttribute(): string
    {
        return DisasterReport::disasterTypeLabel($this->hazard_type);
    }

    /**
     * Kelas warna tingkat peringatan untuk tampilan warga: [latar, garis tepi, lencana].
     *
     * @return array{0: string, 1: string, 2: string}
     */
    public function getLevelToneAttribute(): array
    {
        return match ($this->level) {
            'awas' => ['bg-red-50', 'border-red-700', 'bg-red-700 text-white'],
            'siaga' => ['bg-orange-50', 'border-orange-600', 'bg-orange-600 text-white'],
            default => ['bg-yellow-50', 'border-yellow-500', 'bg-yellow-400 text-yellow-950'],
        };
    }

    public static function levelRank(string $level): int
    {
        return (int) array_search($level, self::LEVELS, true);
    }

    /**
     * Peringatan aktif yang sedang berlaku untuk ditampilkan ke warga.
     */
    public function scopeCurrentlyActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now());
    }
}
