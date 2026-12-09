<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AidPackage extends Model
{
    use HasFactory;

    protected $table = 'aid_packages';

    protected $fillable = [
        'name',
        'target',
        'description',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function packageItems(): HasMany
    {
        return $this->hasMany(AidPackageItem::class, 'aid_package_id');
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(Distribution::class, 'aid_package_id');
    }

    public function getTargetLabelAttribute(): string
    {
        return match ($this->target) {
            'keluarga' => 'Keluarga',
            'jiwa' => 'Per Jiwa',
            'balita' => 'Balita',
            'lansia' => 'Lansia',
            default => ucfirst((string) $this->target),
        };
    }
}
