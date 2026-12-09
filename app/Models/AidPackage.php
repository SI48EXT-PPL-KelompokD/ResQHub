<?php

namespace App\Models;

use Database\Factories\AidPackageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AidPackage extends Model
{
    /** @use HasFactory<AidPackageFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'target',
        'description',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function packageItems(): HasMany
    {
        return $this->hasMany(AidPackageItem::class);
    }

    public function items()
    {
        return $this->belongsToMany(Item::class, 'aid_package_items')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function creator(): BelongsTo
    {
        return $this->createdBy();
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(Distribution::class);
    }

    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        return $query->when($search, fn (Builder $q) => $q->where('name', 'like', "%{$search}%"));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isUsed(): bool
    {
        return $this->distributions()->exists();
    }

    /**
     * @return array<int, array{item: Item, quantity: int, total: int}>
     */
    public function requirementsFor(int $targetCount): array
    {
        $targetCount = max(1, $targetCount);

        return $this->packageItems->map(fn (AidPackageItem $packageItem) => [
            'item' => $packageItem->item,
            'quantity' => (int) $packageItem->quantity,
            'total' => (int) $packageItem->quantity * $targetCount,
        ])->values()->all();
    }

    /**
     * Jumlah sasaran di posko sesuai jenis paket: jumlah keluarga, jiwa, balita, atau lansia yang masih aktif.
     */
    public function targetCountForShelter(int $shelterId): int
    {
        $active = fn () => Refugee::query()
            ->where('shelter_id', $shelterId)
            ->whereIn('status', ['di_posko', 'pindah']);

        return match ($this->target) {
            'keluarga' => $active()->count(),
            'jiwa' => (int) $active()->sum('members'),
            'balita' => (int) $active()->sum('infants'),
            'lansia' => (int) $active()->sum('elderly'),
            default => 0,
        };
    }

    public function getTargetLabelAttribute(): string
    {
        return [
            'keluarga' => 'Keluarga',
            'jiwa' => 'Jiwa',
            'balita' => 'Balita',
            'lansia' => 'Lansia',
        ][$this->target] ?? ucfirst($this->target);
    }
}
