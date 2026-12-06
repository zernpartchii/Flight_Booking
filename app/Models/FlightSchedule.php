<?php

namespace App\Models;

use App\Enums\ScheduleStatus;
use App\Enums\TravelClass;
use App\Services\SeatInventory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FlightSchedule extends Model
{
    protected $fillable = ['flight_id', 'departs_at', 'arrives_at', 'status', 'notes'];

    protected $casts = [
        'departs_at' => 'datetime',
        'arrives_at' => 'datetime',
        'status' => ScheduleStatus::class,
    ];

    public function flight(): BelongsTo
    {
        return $this->belongsTo(Flight::class);
    }

    public function outboundBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'outbound_schedule_id');
    }

    public function returnBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'return_schedule_id');
    }

    /** All bookings that include this schedule on either leg. */
    public function bookingsQuery(): Builder
    {
        return Booking::query()->where(fn ($q) => $q
            ->where('outbound_schedule_id', $this->id)
            ->orWhere('return_schedule_id', $this->id));
    }

    /** Schedules that customers may still book. */
    public function scopeBookable(Builder $query): Builder
    {
        return $query
            ->whereIn('status', ScheduleStatus::bookable())
            ->where('departs_at', '>', now()->addHours(config('booking.booking_cutoff_hours')))
            ->whereHas('flight', fn ($q) => $q->where('is_active', true)
                ->whereHas('airline', fn ($a) => $a->where('is_active', true)));
    }

    public function isBookable(): bool
    {
        return in_array($this->status->value, ScheduleStatus::bookable(), true)
            && $this->departs_at->greaterThan(now()->addHours(config('booking.booking_cutoff_hours')))
            && $this->flight->is_active
            && $this->flight->airline->is_active;
    }

    public function seatsAvailable(TravelClass $class): int
    {
        return app(SeatInventory::class)->available($this, $class);
    }

    public function durationMinutes(): int
    {
        return (int) $this->departs_at->diffInMinutes($this->arrives_at);
    }

    /** "+1" when the flight lands on a later calendar day. */
    public function dayOffset(): int
    {
        return (int) $this->departs_at->copy()->startOfDay()->diffInDays($this->arrives_at->copy()->startOfDay());
    }
}
