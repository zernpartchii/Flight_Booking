<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\TravelClass;
use App\Enums\TripType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $fillable = [
        'reference', 'user_id', 'trip_type', 'outbound_schedule_id', 'return_schedule_id',
        'travel_class', 'adults', 'children', 'infants', 'outbound_fare', 'return_fare',
        'base_amount', 'taxes_amount', 'fees_amount', 'total_amount',
        'contact_email', 'contact_phone', 'status', 'payment_status',
    ];

    protected $casts = [
        'trip_type' => TripType::class,
        'travel_class' => TravelClass::class,
        'status' => BookingStatus::class,
        'payment_status' => PaymentStatus::class,
        'outbound_fare' => 'decimal:2',
        'return_fare' => 'decimal:2',
        'base_amount' => 'decimal:2',
        'taxes_amount' => 'decimal:2',
        'fees_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'cancelled_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function outbound(): BelongsTo
    {
        return $this->belongsTo(FlightSchedule::class, 'outbound_schedule_id');
    }

    public function inbound(): BelongsTo
    {
        return $this->belongsTo(FlightSchedule::class, 'return_schedule_id');
    }

    public function passengers(): HasMany
    {
        return $this->hasMany(Passenger::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    public function histories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->latest('created_at')->latest('id');
    }

    /** @return array<FlightSchedule> */
    public function legs(): array
    {
        return array_values(array_filter([$this->outbound, $this->inbound]));
    }

    public function seatCount(): int
    {
        return $this->adults + $this->children;
    }

    public function passengerCount(): int
    {
        return $this->adults + $this->children + $this->infants;
    }

    public function isUpcoming(): bool
    {
        return $this->outbound->departs_at->isFuture()
            && in_array($this->status, [BookingStatus::Pending, BookingStatus::Confirmed], true);
    }

    public function customerCanCancel(): bool
    {
        return in_array($this->status, [BookingStatus::Pending, BookingStatus::Confirmed], true)
            && $this->outbound->departs_at->greaterThan(now()->addHours(config('booking.cancellation_cutoff_hours')));
    }

    public function canSubmitPayment(): bool
    {
        return $this->status === BookingStatus::Pending
            && $this->payment_status === PaymentStatus::Unpaid;
    }

    public function scopeSearch($query, ?string $term)
    {
        if (! $term) {
            return $query;
        }

        return $query->where(fn ($q) => $q
            ->where('reference', 'like', "%{$term}%")
            ->orWhere('contact_email', 'like', "%{$term}%")
            ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")));
    }
}
