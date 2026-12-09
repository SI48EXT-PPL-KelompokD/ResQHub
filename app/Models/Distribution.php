<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Distribution extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'shelter_id',
        'item_id',
        'aid_package_id',
        'refugee_id',
        'recipient_note',
        'quantity',
        'photo_path',
        'distributed_by',
        'distributed_at',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'distributed_at' => 'datetime',
        ];
    }

    public function shelter(): BelongsTo
    {
        return $this->belongsTo(Shelter::class, 'shelter_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function aidPackage(): BelongsTo
    {
        return $this->belongsTo(AidPackage::class, 'aid_package_id');
    }

    public function refugee(): BelongsTo
    {
        return $this->belongsTo(Refugee::class, 'refugee_id')->withTrashed();
    }

    public function aidPackage(): BelongsTo
    {
        return $this->belongsTo(AidPackage::class, 'aid_package_id');
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'distributed_by');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'distribution_id')->latest('id');
    }

    public function isCancelled(): bool
    {
        return ! is_null($this->cancel_reason) || ! is_null($this->deleted_at);
    }

    public function isSameDay(): bool
    {
        if (! $this->distributed_at) {
            return false;
        }

        return $this->distributed_at->isSameDay(now());
    }

    public function canBeModifiedOrCancelled(): bool
    {
        return ! $this->isCancelled() && $this->isSameDay();
    }

    public function isPackageDistribution(): bool
    {
        return ! is_null($this->aid_package_id);
    }

    public function getRecipientDisplayAttribute(): string
    {
        if ($this->refugee) {
            return $this->refugee->head_name;
        }

        return $this->recipient_note ?: '-';
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        return asset('storage/' . ltrim($this->photo_path, '/'));
    }
}
