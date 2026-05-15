<?php


namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Reservation extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'user_id',
        'material_id',
        'start_date',
        'end_date',
        'status',
        'rejection_reason',
    ];

    protected $casts = [
        'status'     => ReservationStatus::class,
        'start_date' => 'date',
        'end_date'   => 'date',
    ];

    // ── Relations ─────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    // ── Utility methods ───────────────────────────────────

    public function isPending(): bool
    {
        return $this->status === ReservationStatus::Pending;
    }

    public function isValidated(): bool
    {
        return $this->status === ReservationStatus::Validated;
    }

    public function isRejected(): bool
    {
        return $this->status === ReservationStatus::Rejected;
    }

    public function isCancelled(): bool
    {
        return $this->status === ReservationStatus::Cancelled;
    }

    // ── Scopes ────────────────────────────────────────────

    /**
     * Detect overlapping reservations on the same material.
     * Excludes cancelled and rejected ones.
     * Optionally excludes a specific reservation (for updates).
     */
    public function scopeConflicting(
        Builder $query,
        string  $materialId,
        string  $startDate,
        string  $endDate,
        ?string $excludeId = null
    ): Builder {
        return $query
            ->where('material_id', $materialId)
            ->whereNotIn('status', [
                ReservationStatus::Cancelled->value,
                ReservationStatus::Rejected->value,
            ])
            ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
            ->where(function (Builder $q) use ($startDate, $endDate) {
                // Overlap condition: existing.start <= new.end AND existing.end >= new.start
                $q->where('start_date', '<=', $endDate)
                  ->where('end_date',   '>=', $startDate);
            });
    }

    /**
     * Only pending reservations.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', ReservationStatus::Pending->value);
    }

    /**
     * Only validated reservations.
     */
    public function scopeValidated(Builder $query): Builder
    {
        return $query->where('status', ReservationStatus::Validated->value);
    }
}
