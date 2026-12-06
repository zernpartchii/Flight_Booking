<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\TravelClass;
use App\Http\Controllers\Controller;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\Flight;
use App\Services\SeatInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FlightController extends Controller
{
    public function index(Request $request)
    {
        $flights = Flight::with('airline', 'origin', 'destination', 'fares')
            ->withCount(['schedules as upcoming_count' => fn ($q) => $q->where('departs_at', '>=', now())])
            ->when($request->query('q'), fn ($q, $term) => $q->where('flight_number', 'like', "%{$term}%"))
            ->when($request->query('airline'), fn ($q, $id) => $q->where('airline_id', $id))
            ->when($request->query('origin'), fn ($q, $id) => $q->where('origin_airport_id', $id))
            ->when($request->query('destination'), fn ($q, $id) => $q->where('destination_airport_id', $id))
            ->when($request->query('status') === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->query('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('flight_number')
            ->paginate(15)
            ->withQueryString();

        return view('admin.flights.index', [
            'flights' => $flights,
            'airlines' => Airline::orderBy('name')->get(),
            'airports' => Airport::orderBy('city')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.flights.form', $this->formData(new Flight(['is_active' => true, 'stops' => 0])));
    }

    public function store(Request $request)
    {
        [$attributes, $fares] = $this->validated($request);

        $flight = DB::transaction(function () use ($attributes, $fares) {
            $flight = Flight::create($attributes);
            foreach ($fares as $class => $fare) {
                $flight->fares()->create(['travel_class' => $class] + $fare);
            }

            return $flight;
        });

        return redirect()->route('admin.flights.show', $flight)
            ->with('success', "Flight {$flight->flight_number} created. Add schedules so customers can book it.");
    }

    public function show(Flight $flight, SeatInventory $inventory)
    {
        $flight->load('airline', 'origin', 'destination', 'fares');
        $schedules = $flight->schedules()->where('departs_at', '>=', now()->startOfDay())->orderBy('departs_at')->take(10)->get();
        $schedules->each(fn ($s) => $s->setRelation('flight', $flight)->occupancy = $inventory->occupancy($s));

        $stats = [
            'upcoming' => $flight->schedules()->where('departs_at', '>=', now())->count(),
            'bookings' => Booking::whereIn('outbound_schedule_id', $flight->schedules()->select('id'))
                ->orWhereIn('return_schedule_id', $flight->schedules()->select('id'))->count(),
        ];

        return view('admin.flights.show', compact('flight', 'schedules', 'stats'));
    }

    public function edit(Flight $flight)
    {
        return view('admin.flights.form', $this->formData($flight->load('fares')));
    }

    public function update(Request $request, Flight $flight, SeatInventory $inventory)
    {
        [$attributes, $fares] = $this->validated($request, $flight);
        $flight->load('fares');

        // Removing a class or shrinking it below what is already sold would strand passengers.
        $upcoming = $flight->schedules()->where('departs_at', '>=', now())->get()->each->setRelation('flight', $flight);
        foreach (TravelClass::cases() as $class) {
            $maxBooked = $upcoming->map(fn ($s) => $flight->fareFor($class) ? $flight->fareFor($class)->seats - $inventory->available($s, $class) : 0)->max() ?? 0;
            $newSeats = $fares[$class->value]['seats'] ?? 0;
            if ($maxBooked > $newSeats) {
                return back()->withInput()->withErrors([
                    "fares.{$class->value}.seats" => "{$class->label()} already has {$maxBooked} seats booked on an upcoming departure.",
                ]);
            }
        }

        DB::transaction(function () use ($flight, $attributes, $fares) {
            $durationChanged = (int) $attributes['duration_minutes'] !== $flight->duration_minutes;
            $flight->update($attributes);

            foreach (TravelClass::cases() as $class) {
                if (isset($fares[$class->value])) {
                    $flight->fares()->updateOrCreate(['travel_class' => $class->value], $fares[$class->value]);
                } else {
                    $flight->fares()->where('travel_class', $class->value)->delete();
                }
            }

            if ($durationChanged) {
                $flight->schedules()->where('departs_at', '>=', now())->get()
                    ->each(fn ($s) => $s->update(['arrives_at' => $s->departs_at->copy()->addMinutes($flight->duration_minutes)]));
            }
        });

        return redirect()->route('admin.flights.show', $flight)->with('success', 'Flight updated.');
    }

    public function toggle(Flight $flight)
    {
        $flight->update(['is_active' => ! $flight->is_active]);

        return back()->with('success', "Flight {$flight->flight_number} " . ($flight->is_active ? 'activated' : 'deactivated — it no longer appears in search') . '.');
    }

    public function destroy(Flight $flight)
    {
        $ids = $flight->schedules()->pluck('id');
        $hasBookings = Booking::whereIn('outbound_schedule_id', $ids)->orWhereIn('return_schedule_id', $ids)->exists();

        if ($hasBookings) {
            return back()->with('error', "Flight {$flight->flight_number} has bookings and cannot be deleted. Deactivate it instead.");
        }

        $flight->delete();

        return redirect()->route('admin.flights.index')->with('success', "Flight {$flight->flight_number} deleted.");
    }

    private function formData(Flight $flight): array
    {
        return [
            'flight' => $flight,
            'airlines' => Airline::orderBy('name')->get(),
            'airports' => Airport::active()->orderBy('city')->get(),
        ];
    }

    /** @return array{0: array, 1: array<string, array{price: float, seats: int}>} */
    private function validated(Request $request, ?Flight $flight = null): array
    {
        $request->merge(['flight_number' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('flight_number')))]);

        $rules = [
            'airline_id' => ['required', Rule::exists('airline', 'airline_id')],
            'flight_number' => ['required', 'regex:/^[A-Z0-9]{2}[0-9]{1,4}$/', Rule::unique('flights')->ignore($flight?->id)],
            'origin_airport_id' => ['required', 'exists:airports,id'],
            'destination_airport_id' => ['required', 'exists:airports,id', 'different:origin_airport_id'],
            'departure_time' => ['required', 'date_format:H:i'],
            'duration_hours' => ['required', 'integer', 'min:0', 'max:20'],
            'duration_mins' => ['required', 'integer', 'min:0', 'max:59'],
            'stops' => ['required', 'integer', 'min:0', 'max:3'],
            'baggage_allowance' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'fares' => ['array'],
        ];
        foreach (TravelClass::values() as $class) {
            $rules["fares.{$class}.enabled"] = ['nullable', 'boolean'];
            $rules["fares.{$class}.price"] = ["required_if:fares.{$class}.enabled,1", 'nullable', 'numeric', 'min:1', 'max:1000000'];
            $rules["fares.{$class}.seats"] = ["required_if:fares.{$class}.enabled,1", 'nullable', 'integer', 'min:1', 'max:1000'];
        }

        $data = $request->validate($rules, [
            'flight_number.regex' => 'Use the airline code followed by up to 4 digits, e.g. XA101.',
            'destination_airport_id.different' => 'Departure and arrival airports must be different.',
            'required_if' => 'Required for an offered class.',
        ], [
            'airline_id' => 'airline', 'origin_airport_id' => 'departure airport', 'destination_airport_id' => 'arrival airport',
        ]);

        $duration = $data['duration_hours'] * 60 + $data['duration_mins'];
        $fares = [];
        foreach (TravelClass::values() as $class) {
            if (! empty($data['fares'][$class]['enabled'])) {
                $fares[$class] = ['price' => (float) $data['fares'][$class]['price'], 'seats' => (int) $data['fares'][$class]['seats']];
            }
        }

        $errors = [];
        if ($duration < 15) {
            $errors['duration_hours'] = 'Flight duration must be at least 15 minutes.';
        }
        if (! $fares) {
            $errors['fares'] = 'Offer at least one travel class.';
        }
        if ($errors) {
            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }

        return [[
            'airline_id' => $data['airline_id'],
            'flight_number' => $data['flight_number'],
            'origin_airport_id' => $data['origin_airport_id'],
            'destination_airport_id' => $data['destination_airport_id'],
            'departure_time' => $data['departure_time'],
            'duration_minutes' => $duration,
            'stops' => $data['stops'],
            'baggage_allowance' => $data['baggage_allowance'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ], $fares];
    }
}
