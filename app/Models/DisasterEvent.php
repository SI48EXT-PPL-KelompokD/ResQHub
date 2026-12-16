<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class DisasterEvent extends Model
{
    use HasFactory;

    protected $table = 'disaster_events';

    protected $fillable = [
        'name',
        'disaster_type',
        'severity',
        'status',
        'regency',
        'lat',
        'lng',
        'started_at',
        'ended_at',
    ];

    protected $casts = [
        'lat' => 'float',
        'lng' => 'float',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    /**
     * Scope untuk kejadian bencana yang masih aktif.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    /**
     * Relasi ke posko-posko evakuasi di bawah kejadian bencana ini.
     */
    public function shelters(): HasMany
    {
        return $this->hasMany(Shelter::class);
    }

    /**
     * Relasi ke laporan kejadian warga yang ditautkan ke kejadian bencana ini.
     */
    public function reports(): HasMany
    {
        return $this->hasMany(DisasterReport::class);
    }

    /**
     * Relasi ke peringatan dini yang terkait kejadian bencana ini.
     */
    public function earlyWarnings(): HasMany
    {
        return $this->hasMany(EarlyWarning::class);
    }

    /**
     * Relasi ke titik kumpul evakuasi pada kejadian bencana ini.
     */
    public function assemblyPoints(): HasMany
    {
        return $this->hasMany(AssemblyPoint::class);
    }

    /**
     * Relasi ke permintaan bantuan darurat (SOS) yang terkait kejadian bencana ini.
     */
    public function sosRequests(): HasMany
    {
        return $this->hasMany(SosRequest::class);
    }

    /**
     * Relasi ke donasi dana yang ditujukan untuk kejadian bencana ini.
     */
    public function fundDonations(): HasMany
    {
        return $this->hasMany(FundDonation::class);
    }

    /**
     * Total nominal donasi dana terverifikasi untuk kejadian ini.
     */
    public function verifiedFundTotal(): float
    {
        return (float) $this->fundDonations()->verified()->sum('amount');
    }

    /**
     * Jumlah donatur unik yang donasinya telah terverifikasi pada kejadian ini.
     */
    public function verifiedFundDonorCount(): int
    {
        return (int) $this->fundDonations()->verified()->distinct('donor_id')->count('donor_id');
    }
}
