<?php

namespace App\Models;

use App\Enums\FundDonationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FundDonation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'donor_id',
        'disaster_event_id',
        'donation_account_id',
        'amount',
        'is_anonymous',
        'proof_path',
        'status',
        'verified_by',
        'verified_at',
        'note',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'is_anonymous' => 'boolean',
            'status' => FundDonationStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    public function disasterEvent(): BelongsTo
    {
        return $this->belongsTo(DisasterEvent::class);
    }

    public function donationAccount(): BelongsTo
    {
        return $this->belongsTo(DonationAccount::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('donor_id', $user->id);
    }

    public function scopeWithStatus(Builder $query, FundDonationStatus $status): Builder
    {
        return $query->where('status', $status->value);
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('status', FundDonationStatus::Terverifikasi->value);
    }

    public function scopeForEvent(Builder $query, int $eventId): Builder
    {
        return $query->where('disaster_event_id', $eventId);
    }

    public function isPending(): bool
    {
        return $this->status === FundDonationStatus::MenungguVerifikasi;
    }

    public function isVerified(): bool
    {
        return $this->status === FundDonationStatus::Terverifikasi;
    }

    public function isRejected(): bool
    {
        return $this->status === FundDonationStatus::Ditolak;
    }

    public function isCancelled(): bool
    {
        return $this->status === FundDonationStatus::Dibatalkan;
    }

    public function displayDonorName(): string
    {
        return $this->is_anonymous ? 'Anonim' : ($this->donor?->name ?? 'Donatur');
    }
}
