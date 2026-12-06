<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\TravelClass;
use App\Models\Booking;
use App\Models\FlightSchedule;

/**
 * Seat availability is derived from bookings rather than stored as a counter,
 * so it can never drift from the bookings that actually hold seats.
 * Infants travel on an adult's lap and do not occupy a seat.
 */
class SeatInventory
{
    /**
     * @param  array<int>  $scheduleIds
     * @return array<int, int> schedule id => seats taken
     */
    public function bookedSeats(array $scheduleIds, TravelClass $class): array
    {
        if (empty($scheduleIds)) {
            return [];
        }

        $booked = array_fill_keys($scheduleIds, 0);

        foreach (['outbound_schedule_id', 'return_schedule_id'] as $column) {
            Booking::query()
                ->selectRaw("{$column} as schedule_id, SUM(adults + children) as seats")
                ->whereIn($column, $scheduleIds)
                ->where('travel_class', $class->value)
                ->whereIn('status', BookingStatus::holdingSeats())
                ->groupBy($column)
                ->pluck('seats', 'schedule_id')
                ->each(function ($seats, $id) use (&$booked) {
                    $booked[$id] = ($booked[$id] ?? 0) + (int) $seats;
                });
        }

        return $booked;
    }

    public function available(FlightSchedule $schedule, TravelClass $class): int
    {
        $fare = $schedule->flight->fareFor($class);

        if (! $fare) {
            return 0;
        }

        $taken = $this->bookedSeats([$schedule->id], $class)[$schedule->id] ?? 0;

        return max(0, $fare->seats - $taken);
    }

    /**
     * Occupancy across all classes for admin views.
     *
     * @return array{capacity:int, booked:int, rate:float}
     */
    public function occupancy(FlightSchedule $schedule): array
    {
        $capacity = 0;
        $booked = 0;

        foreach ($schedule->flight->fares as $fare) {
            $capacity += $fare->seats;
            $booked += $this->bookedSeats([$schedule->id], $fare->travel_class)[$schedule->id] ?? 0;
        }

        return [
            'capacity' => $capacity,
            'booked' => $booked,
            'rate' => $capacity > 0 ? round($booked / $capacity * 100, 1) : 0.0,
        ];
    }
}
