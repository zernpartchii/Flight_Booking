<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\ScheduleStatus;
use App\Enums\TravelClass;
use App\Models\Airport;
use App\Models\Feedback;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function __invoke()
    {
        $airports = Airport::active()->orderBy('city')->get();

        // Cheapest economy fare per route among flights that can still be booked.
        $routes = $this->bookableFares()
            ->selectRaw('f.origin_airport_id, f.destination_airport_id, MIN(ff.price) as price, COUNT(DISTINCT s.id) as departures')
            ->groupBy('f.origin_airport_id', 'f.destination_airport_id')
            ->get();

        $bookingsPerRoute = DB::table('bookings as b')
            ->join('flight_schedules as s', 's.id', '=', 'b.outbound_schedule_id')
            ->join('flights as f', 'f.id', '=', 's.flight_id')
            ->whereIn('b.status', BookingStatus::holdingSeats())
            ->selectRaw('f.origin_airport_id, f.destination_airport_id, COUNT(*) as total')
            ->groupBy('f.origin_airport_id', 'f.destination_airport_id')
            ->get()
            ->mapWithKeys(fn ($r) => ["{$r->origin_airport_id}-{$r->destination_airport_id}" => $r->total]);

        $byId = $airports->keyBy('id');

        $popularRoutes = $routes
            ->map(function ($r) use ($bookingsPerRoute, $byId) {
                $r->origin = $byId->get($r->origin_airport_id);
                $r->destination = $byId->get($r->destination_airport_id);
                $r->bookings = (int) ($bookingsPerRoute["{$r->origin_airport_id}-{$r->destination_airport_id}"] ?? 0);

                return $r;
            })
            ->filter(fn ($r) => $r->origin && $r->destination)
            ->sortByDesc(fn ($r) => [$r->bookings, $r->departures])
            ->take(6)
            ->values();

        $fromPrices = $routes->groupBy('destination_airport_id')->map->min('price');

        $destinations = $airports->where('is_featured', true)
            ->map(fn ($a) => tap($a, fn ($a) => $a->from_price = $fromPrices->get($a->id)))
            ->sortBy(fn ($a) => $a->from_price === null)
            ->take(6)
            ->values();

        // Cheapest upcoming departure per route over the next 30 days.
        $lowestFares = $this->bookableFares()
            ->where('s.departs_at', '<=', now()->addDays(30))
            ->select('s.id', 's.departs_at', 'f.origin_airport_id', 'f.destination_airport_id', 'ff.price', 'f.flight_number')
            ->orderBy('ff.price')
            ->orderBy('s.departs_at')
            ->limit(300)
            ->get()
            ->unique(fn ($r) => $r->origin_airport_id . '-' . $r->destination_airport_id)
            ->take(4)
            ->map(function ($r) use ($byId) {
                $r->origin = $byId->get($r->origin_airport_id);
                $r->destination = $byId->get($r->destination_airport_id);
                $r->departs_at = \Illuminate\Support\Carbon::parse($r->departs_at);

                return $r;
            })
            ->values();

        $testimonials = Feedback::where('is_published', true)->latest()->take(3)->get();

        return view('home', compact('airports', 'popularRoutes', 'destinations', 'lowestFares', 'testimonials'));
    }

    private function bookableFares()
    {
        return DB::table('flight_schedules as s')
            ->join('flights as f', 'f.id', '=', 's.flight_id')
            ->join('airline as a', 'a.airline_id', '=', 'f.airline_id')
            ->join('flight_fares as ff', fn ($j) => $j->on('ff.flight_id', '=', 'f.id')->where('ff.travel_class', TravelClass::Economy->value))
            ->whereIn('s.status', ScheduleStatus::bookable())
            ->where('s.departs_at', '>', now()->addHours(config('booking.booking_cutoff_hours')))
            ->where('f.is_active', true)
            ->where('a.is_active', true);
    }
}
