<?php

namespace App\Http\Controllers;

use App\Enums\TravelClass;
use App\Enums\TripType;
use App\Models\Airport;
use App\Models\FlightSchedule;
use App\Services\SeatInventory;
use App\Support\FlightSearchRules;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class FlightSearchController extends Controller
{
    public function __construct(private readonly SeatInventory $inventory)
    {
    }

    public function index(Request $request)
    {
        $airports = Airport::active()->orderBy('city')->get();

        // Without a submitted search (e.g. a destination link), show the form pre-filled.
        if (! $request->has('depart')) {
            return view('flights.search', ['airports' => $airports, 'search' => null, 'prefill' => $request->only('from', 'to', 'trip', 'class')]);
        }

        $validator = FlightSearchRules::validator(FlightSearchRules::normalize($request));

        if ($validator->fails()) {
            return view('flights.search', ['airports' => $airports, 'search' => $request->query(), 'searchErrors' => $validator->errors()]);
        }

        $search = $validator->validated() + ['sort' => 'price', 'airlines' => [], 'stops' => null, 'time' => null, 'return' => null, 'outbound' => null];
        $class = TravelClass::from($search['class']);
        $isRound = $search['trip'] === TripType::RoundTrip->value;
        $origin = $airports->firstWhere('code', $search['from']);
        $destination = $airports->firstWhere('code', $search['to']);
        $seats = $search['adults'] + $search['children'];

        $leg = 'outbound';
        $outbound = null;

        if ($isRound && $search['outbound']) {
            $outbound = FlightSchedule::with('flight.airline', 'flight.origin', 'flight.destination', 'flight.fares')->find($search['outbound']);
            $valid = $outbound
                && $outbound->isBookable()
                && $outbound->flight->origin_airport_id === $origin->id
                && $outbound->flight->destination_airport_id === $destination->id
                && $outbound->flight->fareFor($class)
                && $outbound->seatsAvailable($class) >= $seats;

            if (! $valid) {
                return redirect()->route('flights.search', collect($search)->except('outbound')->all())
                    ->with('error', 'That departure flight is no longer available. Please choose another.');
            }
            $leg = 'return';
        }

        [$from, $to, $date] = $leg === 'return'
            ? [$destination, $origin, $search['return']]
            : [$origin, $destination, $search['depart']];

        $all = $this->findFlights($from, $to, $date, $class, $seats, $outbound);

        $results = $all
            ->when($search['airlines'], fn ($c) => $c->filter(fn ($r) => in_array($r['schedule']->flight->airline_id, array_map('intval', $search['airlines']), true)))
            ->when($search['stops'] !== null, fn ($c) => $c->filter(fn ($r) => $search['stops'] === '0' ? $r['schedule']->flight->stops === 0 : $r['schedule']->flight->stops >= 1))
            ->when($search['time'], fn ($c) => $c->filter(fn ($r) => $this->timeOfDay($r['schedule']->departs_at) === $search['time']));

        $results = match ($search['sort']) {
            'duration' => $results->sortBy(fn ($r) => $r['schedule']->durationMinutes()),
            'earliest' => $results->sortBy(fn ($r) => $r['schedule']->departs_at),
            'latest' => $results->sortByDesc(fn ($r) => $r['schedule']->departs_at),
            default => $results->sortBy(fn ($r) => (float) $r['fare']->price),
        };
        // Flights without enough seats go last whatever the sort.
        $results = $results->sortBy(fn ($r) => $r['enough'] ? 0 : 1)->values();

        $airlines = $all->map(fn ($r) => $r['schedule']->flight->airline)->unique('airline_id')->sortBy('name')->values();

        $alternativeDates = $all->isEmpty() ? $this->otherDates($from, $to, $date, $outbound) : collect();

        return view('flights.search', compact(
            'airports', 'search', 'results', 'airlines', 'leg', 'outbound', 'from', 'to', 'date', 'class', 'alternativeDates', 'all'
        ));
    }

    /** @return Collection<int, array{schedule: FlightSchedule, fare: \App\Models\FlightFare, available: int, enough: bool}> */
    private function findFlights(Airport $from, Airport $to, string $date, TravelClass $class, int $seats, ?FlightSchedule $after): Collection
    {
        $schedules = FlightSchedule::bookable()
            ->with('flight.airline', 'flight.origin', 'flight.destination', 'flight.fares')
            ->whereDate('departs_at', $date)
            ->whereHas('flight', fn ($q) => $q
                ->where('origin_airport_id', $from->id)
                ->where('destination_airport_id', $to->id)
                ->whereHas('fares', fn ($f) => $f->where('travel_class', $class->value)))
            ->when($after, fn ($q) => $q->where('departs_at', '>', $after->arrives_at))
            ->get();

        $booked = $this->inventory->bookedSeats($schedules->pluck('id')->all(), $class);

        return $schedules->map(function (FlightSchedule $schedule) use ($class, $booked, $seats) {
            $fare = $schedule->flight->fareFor($class);
            $available = max(0, $fare->seats - ($booked[$schedule->id] ?? 0));

            return ['schedule' => $schedule, 'fare' => $fare, 'available' => $available, 'enough' => $available >= $seats];
        });
    }

    /** Other days this route operates, to suggest when a search finds nothing. */
    private function otherDates(Airport $from, Airport $to, string $date, ?FlightSchedule $after): Collection
    {
        return FlightSchedule::bookable()
            ->whereHas('flight', fn ($q) => $q->where('origin_airport_id', $from->id)->where('destination_airport_id', $to->id))
            ->when($after, fn ($q) => $q->where('departs_at', '>', $after->arrives_at))
            ->where('departs_at', '>=', Carbon::parse($date)->subDays(7)->startOfDay())
            ->orderBy('departs_at')
            ->limit(60)
            ->pluck('departs_at')
            ->map(fn ($d) => $d->toDateString())
            ->unique()
            ->reject(fn ($d) => $d === $date)
            ->sortBy(fn ($d) => abs(Carbon::parse($d)->diffInDays(Carbon::parse($date), false)))
            ->take(5)
            ->sort()
            ->values();
    }

    private function timeOfDay(Carbon $time): string
    {
        return match (true) {
            $time->hour >= 5 && $time->hour < 12 => 'morning',
            $time->hour >= 12 && $time->hour < 17 => 'afternoon',
            $time->hour >= 17 && $time->hour < 21 => 'evening',
            default => 'night',
        };
    }
}
