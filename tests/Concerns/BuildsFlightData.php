<?php

namespace Tests\Concerns;

use App\Enums\ScheduleStatus;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\AppointmentSlot;
use App\Models\Flight;
use App\Models\FlightSchedule;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

trait BuildsFlightData
{
    protected function admin(): User
    {
        $u = new User(['name' => 'Admin User', 'email' => 'admin' . uniqid() . '@test.local', 'password' => Hash::make('secret-123')]);
        $u->role = User::ROLE_ADMIN;
        $u->save();

        return $u;
    }

    protected function customer(array $attrs = []): User
    {
        return User::create(array_merge([
            'name' => 'Juan Dela Cruz',
            'email' => 'juan' . uniqid() . '@test.local',
            'phone' => '+63 917 123 4567',
            'password' => Hash::make('secret-123'),
        ], $attrs));
    }

    protected function airport(string $code, string $city): Airport
    {
        return Airport::firstOrCreate(['code' => $code], ['name' => "{$city} Airport", 'city' => $city, 'is_active' => true]);
    }

    /** A flight MNL→CEB (or given route) with economy and business fares. */
    protected function flight(array $opts = []): Flight
    {
        $airline = Airline::firstOrCreate(['code' => 'TA'], ['name' => 'Test Air', 'seats' => 180, 'is_active' => true]);
        $from = $this->airport($opts['from'] ?? 'MNL', $opts['from_city'] ?? 'Manila');
        $to = $this->airport($opts['to'] ?? 'CEB', $opts['to_city'] ?? 'Cebu');

        $flight = Flight::create([
            'airline_id' => $airline->airline_id,
            'flight_number' => $opts['number'] ?? 'TA' . random_int(100, 9999),
            'origin_airport_id' => $from->id,
            'destination_airport_id' => $to->id,
            'departure_time' => '08:00',
            'duration_minutes' => 90,
            'stops' => 0,
            'baggage_allowance' => '20 kg',
            'is_active' => true,
        ]);
        $flight->fares()->create(['travel_class' => 'economy', 'price' => $opts['price'] ?? 2000, 'seats' => $opts['seats'] ?? 100]);
        $flight->fares()->create(['travel_class' => 'business', 'price' => 6000, 'seats' => 10]);

        return $flight;
    }

    protected function schedule(Flight $flight, ?Carbon $departs = null): FlightSchedule
    {
        $departs ??= now()->addDays(5)->setTime(8, 0);

        return $flight->schedules()->create([
            'departs_at' => $departs,
            'arrives_at' => $departs->copy()->addMinutes($flight->duration_minutes),
            'status' => ScheduleStatus::Scheduled,
        ]);
    }

    protected function slot(?Carbon $date = null, int $capacity = 1): AppointmentSlot
    {
        return AppointmentSlot::create([
            'date' => ($date ?? now()->addDays(3))->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'capacity' => $capacity,
            'is_active' => true,
        ]);
    }

    protected function passengerPayload(array $types, ?Carbon $travel = null): array
    {
        $travel ??= now()->addDays(5);
        $ages = ['adult' => 30, 'child' => 6, 'infant' => 1];

        return array_map(fn ($t) => [
            'first_name' => 'Maria',
            'last_name' => ucfirst($t),
            'date_of_birth' => $travel->copy()->subYears($ages[$t])->subMonth()->toDateString(),
            'gender' => 'female',
            'nationality' => 'Filipino',
        ], $types);
    }
}
