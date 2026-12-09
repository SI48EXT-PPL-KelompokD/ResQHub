<?php

namespace App\Models;

use App\Support\RegencyCoordinates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use InvalidArgumentException;

class VolunteerProfile extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'domicile_lat',
        'domicile_lng',
        'radius_km',
        'availability',
        'str_number',
        'certificate_path',
    ];

    protected static function booted(): void
    {
        static::saving(function (VolunteerProfile $profile): void {
            if ($profile->domicile_lat !== null || $profile->domicile_lng !== null) {
                return;
            }

            $center = RegencyCoordinates::for($profile->user?->regency);

            if ($center === null) {
                return;
            }

            $profile->domicile_lat = $center['lat'];
            $profile->domicile_lng = $center['lng'];
        });

        static::deleting(function (VolunteerProfile $profile): void {
            if ($profile->hasActiveTask()) {
                throw new InvalidArgumentException('Profil tidak dapat dihapus selama masih memiliki penugasan aktif.');
            }
        });
    }

    public function hasActiveTask(): bool
    {
        return $this->assignments()
            ->whereNotIn('status', ['ditolak'])
            ->whereHas('volunteerTask', fn ($query) => $query->whereIn('status', ['terbuka', 'berjalan']))
            ->exists();
    }

    /**
     * Koordinat domisili efektif: pakai kolom tersimpan, atau turunkan dari
     * wilayah pengguna bila profil lama belum punya koordinat.
     */
    public function resolvedLatitude(): ?float
    {
        if ($this->domicile_lat !== null) {
            return (float) $this->domicile_lat;
        }

        return RegencyCoordinates::for($this->user?->regency)['lat'] ?? null;
    }

    public function resolvedLongitude(): ?float
    {
        if ($this->domicile_lng !== null) {
            return (float) $this->domicile_lng;
        }

        return RegencyCoordinates::for($this->user?->regency)['lng'] ?? null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'volunteer_skill')->withTimestamps();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TaskAssignment::class);
    }

    public function getHasMedicalSkillAttribute(): bool
    {
        return $this->skills->contains(
            fn (Skill $skill) => str_contains(strtolower($skill->name), 'medis')
        );
    }

    public function getIsCompleteAttribute(): bool
    {
        return filled($this->user?->regency) && $this->skills->isNotEmpty();
    }

    public function getReadinessLabelAttribute(): string
    {
        if (! $this->is_complete) {
            return 'Belum Lengkap';
        }

        return $this->availability === 'siap' ? 'Siap Ditugaskan' : 'Tidak Siap';
    }

    public function scopeReadyForRecommendation($query)
    {
        return $query->where('availability', 'siap');
    }
}
