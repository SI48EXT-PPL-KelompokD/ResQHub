<?php

namespace App\Models;

use App\Models\Concerns\HasShelterCapacity;
use App\Models\Concerns\HasShelterLocation;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $disaster_event_id
 * @property int $coordinator_id
 * @property string $name
 * @property string $address
 * @property float $lat
 * @property float $lng
 * @property int $capacity
 * @property int $occupancy
 * @property string $contact
 * @property string $status
 * @property string|null $close_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $coordinator
 * @property-read Collection<int, Refugee> $refugees
 * @property-read Collection<int, Refugee> $activeRefugees
 * @property-read Collection<int, RefugeeMovement> $outgoingMovements
 * @property-read Collection<int, RefugeeMovement> $incomingMovements
 * @property-read Collection<int, Distribution> $distributions
 *
 * @method static Builder|Shelter query()
 */
class Shelter extends Model
{
    use HasFactory;
    use HasShelterCapacity;
    use HasShelterLocation;

    protected $table = 'shelters';

    protected $fillable = [
        'disaster_event_id',
        'coordinator_id',
        'name',
        'address',
        'lat',
        'lng',
        'capacity',
        'occupancy',
        'contact',
        'status',
        'close_reason',
    ];

    protected $casts = [
        'lat' => 'float',
        'lng' => 'float',
        'capacity' => 'integer',
        'occupancy' => 'integer',
    ];

    /**
     * Kejadian bencana terkait posko ini.
     */
    public function disasterEvent(): BelongsTo
    {
        return $this->belongsTo(DisasterEvent::class, 'disaster_event_id');
    }

    /**
     * Koordinator pengelola posko (User).
     */
    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinator_id');
    }

    /**
     * Seluruh data pengungsi pada posko ini.
     */
    public function refugees(): HasMany
    {
        return $this->hasMany(Refugee::class, 'shelter_id');
    }

    /**
     * Data pengungsi yang masih aktif pada posko ini.
     */
    public function activeRefugees(): HasMany
    {
        return $this->hasMany(Refugee::class, 'shelter_id')
            ->whereIn('status', ['di_posko', 'pindah']);
    }

    /**
     * Riwayat perpindahan pengungsi yang keluar dari posko ini.
     */
    public function outgoingMovements(): HasMany
    {
        return $this->hasMany(RefugeeMovement::class, 'from_shelter_id');
    }

    /**
     * Riwayat perpindahan pengungsi yang masuk ke posko ini.
     */
    public function incomingMovements(): HasMany
    {
        return $this->hasMany(RefugeeMovement::class, 'to_shelter_id');
    }

    /**
     * Riwayat penyaluran bantuan dari posko ini.
     */
    public function distributions(): HasMany
    {
        return $this->hasMany(Distribution::class, 'shelter_id');
    }

    /**
     * Kebutuhan bantuan yang diajukan posko ini.
     */
    public function aidNeeds(): HasMany
    {
        return $this->hasMany(AidNeed::class, 'shelter_id');
    }

    /**
     * Stok logistik yang tersimpan di posko ini.
     */
    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class, 'shelter_id');
    }

    /**
     * Titik kumpul evakuasi yang mengarah ke posko ini.
     */
    public function assemblyPoints(): HasMany
    {
        return $this->hasMany(AssemblyPoint::class, 'shelter_id');
    }

    /**
     * Fasilitas yang tersedia di posko ini.
     */
    public function facilities(): HasMany
    {
        return $this->hasMany(ShelterFacility::class, 'shelter_id');
    }

    /**
     * Jumlah fasilitas yang berstatus "Tidak Berfungsi" pada posko ini.
     */
    public function getBrokenFacilitiesCountAttribute(): int
    {
        if ($this->relationLoaded('facilities')) {
            return $this->facilities->where('condition', 'tidak_berfungsi')->count();
        }

        return $this->facilities()->broken()->count();
    }

    /**
     * Jumlah fasilitas yang perlu perhatian (Rusak Ringan / Tidak Berfungsi).
     */
    public function getNeedsAttentionFacilitiesCountAttribute(): int
    {
        if ($this->relationLoaded('facilities')) {
            return $this->facilities->whereIn('condition', ['rusak_ringan', 'tidak_berfungsi'])->count();
        }

        return $this->facilities()->needsAttention()->count();
    }

    /**
     * Scope posko kelolaan koordinator tertentu (kecuali jika admin yang mengakses).
     */
    public function scopeForCoordinator(Builder $query, int $userId): Builder
    {
        return $query->where('coordinator_id', $userId);
    }

    /**
     * Posko yang boleh dikelola pengguna: admin melihat semua, koordinator hanya miliknya.
     */
    public function scopeManagedBy(Builder $query, User $user): Builder
    {
        return $user->isAdmin() ? $query : $query->where('coordinator_id', $user->id);
    }

    /**
     * Scope posko yang berstatus aktif.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    /**
     * Scope posko yang masih beroperasi (tidak ditutup).
     */
    public function scopeOperational(Builder $query): Builder
    {
        return $query->where('status', '!=', 'ditutup');
    }

    /**
     * Nomor telepon yang dapat dipanggil dari kolom kontak (misal: "0812345 (Pak Budi)" menjadi "0812345").
     */
    public function getContactPhoneAttribute(): ?string
    {
        if (! preg_match('/\+?\d[\d\s\-]{5,}\d/', (string) $this->contact, $matches)) {
            return null;
        }

        return preg_replace('/[\s\-]/', '', $matches[0]);
    }
}
