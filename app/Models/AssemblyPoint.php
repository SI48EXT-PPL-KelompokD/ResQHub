<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Titik kumpul evakuasi (PBI-06).
 *
 * @property int $id
 * @property int $disaster_event_id
 * @property int|null $shelter_id
 * @property int|null $coordinator_id
 * @property string $name
 * @property string $place_type
 * @property float $lat
 * @property float $lng
 * @property int $capacity
 * @property string $status
 * @property string|null $access_note
 * @property-read DisasterEvent $disasterEvent
 * @property-read Shelter|null $shelter
 */
class AssemblyPoint extends Model
{
    use HasFactory;

    protected $table = 'assembly_points';

    /**
     * Jenis tempat titik kumpul.
     */
    public const PLACE_TYPES = [
        'lapangan' => 'Lapangan',
        'gedung' => 'Gedung',
        'dataran_tinggi' => 'Dataran Tinggi',
        'lainnya' => 'Lainnya',
    ];

    /**
     * Status keamanan titik kumpul.
     */
    public const STATUSES = [
        'aktif' => 'Aktif',
        'tidak_aman' => 'Tidak Aman',
    ];

    protected $fillable = [
        'disaster_event_id',
        'shelter_id',
        'coordinator_id',
        'name',
        'place_type',
        'lat',
        'lng',
        'capacity',
        'status',
        'access_note',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'capacity' => 'integer',
        ];
    }

    /**
     * Kejadian bencana tempat titik kumpul ini dibuka.
     */
    public function disasterEvent(): BelongsTo
    {
        return $this->belongsTo(DisasterEvent::class, 'disaster_event_id');
    }

    /**
     * Posko tujuan evakuasi dari titik kumpul ini (opsional).
     */
    public function shelter(): BelongsTo
    {
        return $this->belongsTo(Shelter::class, 'shelter_id');
    }

    /**
     * Koordinator pemilik titik kumpul.
     */
    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinator_id');
    }

    /**
     * Titik kumpul yang kejadian bencananya masih aktif, sehingga tampil di publik.
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereHas('disasterEvent', fn (Builder $q) => $q->where('status', 'aktif'));
    }

    /**
     * Titik kumpul yang berstatus aman digunakan.
     */
    public function scopeSafe(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    /**
     * Jarak Haversine (km) dari titik ini ke koordinat tertentu.
     */
    public function distanceTo(float $lat, float $lng): float
    {
        $a = sin(deg2rad($lat - $this->lat) / 2) ** 2
            + cos(deg2rad($this->lat)) * cos(deg2rad($lat)) * sin(deg2rad($lng - $this->lng) / 2) ** 2;

        return 6371 * 2 * asin(min(1.0, sqrt($a)));
    }

    public function getPlaceTypeLabelAttribute(): string
    {
        return self::PLACE_TYPES[$this->place_type] ?? $this->place_type;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
