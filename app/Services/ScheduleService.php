<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\ScheduleStatus;
use App\Models\Flight;
use App\Models\FlightSchedule;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ScheduleService
{
    public function __construct(private readonly BookingService $bookings)
    {
    }

    /**
     * Create one schedule per matching day in the range. Days on which the flight
     * already operates are skipped, so a flight never runs twice on the same day.
     *
     * @param  array<int>  $weekdays  ISO days 1 (Mon) – 7 (Sun); empty means every day
     * @return array{created:int, skipped:array<string>}
     */
    public function createRange(Flight $flight, string $from, string $to, array $weekdays, ?string $time = null): array
    {
        $time = $time ?: substr($flight->departure_time, 0, 5);
        $existing = $flight->schedules()
            ->whereBetween('departs_at', [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()])
            ->pluck('departs_at')
            ->map(fn ($d) => $d->toDateString())
            ->all();

        $created = 0;
        $skipped = [];

        DB::transaction(function () use ($flight, $from, $to, $weekdays, $time, $existing, &$created, &$skipped) {
            foreach (CarbonPeriod::create($from, $to) as $day) {
                if ($weekdays && ! in_array($day->dayOfWeekIso, $weekdays, true)) {
                    continue;
                }
                if (in_array($day->toDateString(), $existing, true)) {
                    $skipped[] = $day->toDateString();
                    continue;
                }
                $departs = Carbon::parse($day->toDateString() . ' ' . $time);
                if ($departs->isPast()) {
                    $skipped[] = $day->toDateString();
                    continue;
                }
                $flight->schedules()->create([
                    'departs_at' => $departs,
                    'arrives_at' => $departs->copy()->addMinutes($flight->duration_minutes),
                    'status' => ScheduleStatus::Scheduled,
                ]);
                $created++;
            }
        });

        return ['created' => $created, 'skipped' => $skipped];
    }

    public function hasConflict(Flight $flight, Carbon $departs, ?int $ignoreId = null): bool
    {
        return $flight->schedules()
            ->whereDate('departs_at', $departs->toDateString())
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    /** Cancelling a schedule cancels the bookings on it, each with a history entry. */
    public function cancel(FlightSchedule $schedule, User $admin, string $reason): int
    {
        return DB::transaction(function () use ($schedule, $admin, $reason) {
            $schedule->update(['status' => ScheduleStatus::Cancelled, 'notes' => $reason]);

            $affected = $schedule->bookingsQuery()
                ->whereIn('status', [BookingStatus::Pending->value, BookingStatus::Confirmed->value])
                ->get();

            foreach ($affected as $booking) {
                $this->bookings->changeStatus($booking, BookingStatus::Cancelled, $admin, "Flight cancelled: {$reason}");
            }

            return $affected->count();
        });
    }
}
