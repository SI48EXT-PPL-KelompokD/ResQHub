<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'unit',
        'min_threshold',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_threshold' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function aidNeeds(): HasMany
    {
        return $this->hasMany(AidNeed::class);
    }

    public function aidPackageItems(): HasMany
    {
        return $this->hasMany(AidPackageItem::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    /**
     * Barang dianggap terpakai jika pernah dipakai di kebutuhan, paket, atau tercatat di stok posko.
     * Barang terpakai hanya boleh dinonaktifkan, bukan dihapus, agar riwayat dan stok tidak hilang.
     */
    public function isInUse(): bool
    {
        return $this->aidNeeds()->withTrashed()->exists()
            || $this->aidPackageItems()->exists()
            || $this->stocks()->withTrashed()->exists()
            || $this->distributions()->exists();
    }

    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        return $query->when($search, fn (Builder $q) => $q->where('name', 'like', "%{$search}%"));
    }

    public function scopeCategory(Builder $query, ?string $category): Builder
    {
        return $query->when($category, fn (Builder $q) => $q->where('category', $category));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(Distribution::class);
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'pangan' => 'Pangan',
            'sandang' => 'Sandang',
            'kebersihan' => 'Kebersihan',
            'obat_obatan' => 'Obat-obatan',
            'perlengkapan_bayi' => 'Perlengkapan Bayi',
            'peralatan' => 'Peralatan',
            default => ucfirst(str_replace('_', ' ', $this->category ?? '')),
        };
    }
}
