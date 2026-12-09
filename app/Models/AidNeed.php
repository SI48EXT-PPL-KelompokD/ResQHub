<?php

namespace App\Models;

use Database\Factories\AidNeedFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AidNeed extends Model
{
    /** @use HasFactory<AidNeedFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'aid_needs';

    protected $fillable = [
        'shelter_id',
        'item_id',
        'qty_needed',
        'qty_pledged',
        'qty_fulfilled',
        'priority',
        'deadline',
        'status',
        'close_reason',
    ];

    protected function casts(): array
    {
        return [
            'qty_needed' => 'integer',
            'qty_pledged' => 'integer',
            'qty_fulfilled' => 'integer',
            'deadline' => 'date',
        ];
    }

    public function shelter(): BelongsTo
    {
        return $this->belongsTo(Shelter::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function goodsDonations(): HasMany
    {
        return $this->hasMany(GoodsDonation::class);
    }

    /**
     * Sisa yang masih perlu dijanjikan donatur: dikurangi janji aktif dan barang yang sudah terpenuhi.
     * Harus sama dengan rumus sisa di form donasi dan papan kebutuhan publik.
     */
    public function remainingQuantity(): int
    {
        return max($this->qty_needed - $this->qty_pledged - $this->qty_fulfilled, 0);
    }

    /**
     * Persentase progres untuk bar bertingkat: bagian terpenuhi dan bagian dijanjikan (tidak melebihi 100%).
     *
     * @return array{fulfilled: int, pledged: int}
     */
    public function progressPercent(): array
    {
        if ($this->qty_needed <= 0) {
            return ['fulfilled' => 0, 'pledged' => 0];
        }

        $fulfilled = min(100, (int) round($this->qty_fulfilled / $this->qty_needed * 100));
        $pledged = min(100 - $fulfilled, (int) round($this->qty_pledged / $this->qty_needed * 100));

        return ['fulfilled' => $fulfilled, 'pledged' => $pledged];
    }
}
