<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class TourDeparture extends Model
{
    protected $fillable = [
        'tour_id',
        'date',
        'time',
        'capacity',
        'price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'capacity' => 'integer',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'departure_id');
    }

    /** Active departures from today onward, soonest first. */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereDate('date', '>=', now()->toDateString())
            ->orderBy('date')
            ->orderBy('time');
    }

    /**
     * Seats held by live bookings: confirmed ones, plus pending ones still
     * inside the hold window. A pending hold older than the window no longer
     * counts, so seats come back on their own even where no scheduler runs
     * (Vercel serverless has no cron for bookings:expire-holds).
     */
    public function seatsTaken(?int $exceptBookingId = null): int
    {
        return (int) $this->bookings()
            ->when($exceptBookingId, fn ($query) => $query->whereKeyNot($exceptBookingId))
            ->holdingSeats()
            ->sum(DB::raw('adults + children'));
    }

    /**
     * Public list for a set of departures with ONE seat-count query
     * instead of one per departure.
     */
    public static function publicList(iterable $departures): array
    {
        $departures = collect($departures);

        $taken = $departures->isEmpty() ? collect() : Booking::query()
            ->whereIn('departure_id', $departures->pluck('id'))
            ->holdingSeats()
            ->selectRaw('departure_id, SUM(adults + children) as seats')
            ->groupBy('departure_id')
            ->pluck('seats', 'departure_id');

        return $departures
            ->map(fn (TourDeparture $departure) => $departure->toPublicArray((int) ($taken[$departure->id] ?? 0)))
            ->values()
            ->all();
    }

    public function seatsRemaining(?int $exceptBookingId = null): int
    {
        return max(0, (int) $this->capacity - $this->seatsTaken($exceptBookingId));
    }

    public function isSoldOut(): bool
    {
        return $this->seatsRemaining() <= 0;
    }

    /** The price a guest pays on this departure (override wins). */
    public function effectivePrice(): float
    {
        return $this->price !== null ? (float) $this->price : (float) $this->tour->price;
    }

    /** Public shape shared by the tour page and the checkout. */
    public function toPublicArray(?int $taken = null): array
    {
        $remaining = $taken === null
            ? $this->seatsRemaining()
            : max(0, (int) $this->capacity - $taken);

        return [
            'id' => $this->id,
            'date' => $this->date->format('Y-m-d'),
            'time' => $this->time ? substr((string) $this->time, 0, 5) : null,
            'capacity' => (int) $this->capacity,
            'price' => $this->price !== null ? (float) $this->price : null,
            'seats_remaining' => $remaining,
            'sold_out' => $remaining <= 0,
        ];
    }
}
