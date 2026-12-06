<?php

namespace Database\Seeders;

use App\Enums\TravelClass;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\AppointmentSlot;
use App\Models\Flight;
use App\Services\ScheduleService;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;

/**
 * DEMONSTRATION DATA — fictional airlines and timetables for trying the system.
 * It creates no bookings, payments or customers, so every dashboard figure
 * comes from real activity. Turn on BOOKING_DEMO_NOTICE while it is loaded.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AirportSeeder::class);

        $airlines = collect([
            ['XA', 'Archipelago Air (Demo)', 180],
            ['XC', 'Coral Wings (Demo)', 150],
            ['XS', 'Sunrise Airways (Demo)', 120],
        ])->mapWithKeys(fn ($a) => [$a[0] => Airline::updateOrCreate(['code' => $a[0]], ['name' => $a[1], 'seats' => $a[2], 'is_active' => true])]);

        $airports = Airport::pluck('id', 'code');

        // [airline, number, from, to, departure, minutes, stops, economy fare, classes, weekdays]
        $routes = [
            ['XA', 'XA101', 'MNL', 'CEB', '06:00', 85, 0, 2450, 'EPB', []],
            ['XA', 'XA102', 'CEB', 'MNL', '09:10', 85, 0, 2450, 'EPB', []],
            ['XC', 'XC211', 'MNL', 'CEB', '13:30', 90, 0, 1990, 'E', []],
            ['XC', 'XC212', 'CEB', 'MNL', '16:45', 90, 0, 1990, 'E', []],
            ['XS', 'XS305', 'MNL', 'CEB', '19:15', 85, 0, 2890, 'EPBF', []],
            ['XS', 'XS306', 'CEB', 'MNL', '21:40', 85, 0, 2890, 'EPBF', []],
            ['XA', 'XA121', 'MNL', 'DVO', '07:20', 115, 0, 3250, 'EPB', []],
            ['XA', 'XA122', 'DVO', 'MNL', '10:30', 115, 0, 3250, 'EPB', []],
            ['XC', 'XC241', 'MNL', 'DVO', '15:00', 120, 0, 2790, 'E', [1, 3, 5, 7]],
            ['XC', 'XC242', 'DVO', 'MNL', '18:20', 120, 0, 2790, 'E', [1, 3, 5, 7]],
            ['XC', 'XC251', 'MNL', 'PPS', '08:15', 80, 0, 2190, 'E', []],
            ['XC', 'XC252', 'PPS', 'MNL', '10:25', 80, 0, 2190, 'E', []],
            ['XA', 'XA131', 'MNL', 'TAG', '05:45', 90, 0, 2590, 'EP', []],
            ['XA', 'XA132', 'TAG', 'MNL', '08:30', 90, 0, 2590, 'EP', []],
            ['XS', 'XS321', 'MNL', 'MPH', '07:00', 60, 0, 3490, 'EB', []],
            ['XS', 'XS322', 'MPH', 'MNL', '08:40', 60, 0, 3490, 'EB', []],
            ['XS', 'XS341', 'MNL', 'IAO', '11:00', 115, 0, 4150, 'E', [2, 4, 6]],
            ['XS', 'XS342', 'IAO', 'MNL', '13:45', 115, 0, 4150, 'E', [2, 4, 6]],
            ['XA', 'XA141', 'CEB', 'DVO', '12:10', 70, 0, 1850, 'E', []],
            ['XA', 'XA142', 'DVO', 'CEB', '14:10', 70, 0, 1850, 'E', []],
            ['XC', 'XC261', 'MNL', 'GES', '09:30', 190, 1, 3390, 'E', [1, 4]],
            ['XC', 'XC262', 'GES', 'MNL', '14:30', 190, 1, 3390, 'E', [1, 4]],
            ['XA', 'XA151', 'MNL', 'ILO', '10:40', 75, 0, 2090, 'E', []],
            ['XA', 'XA152', 'ILO', 'MNL', '12:45', 75, 0, 2090, 'E', []],
        ];

        $classes = ['E' => TravelClass::Economy, 'P' => TravelClass::PremiumEconomy, 'B' => TravelClass::Business, 'F' => TravelClass::First];
        $multipliers = ['E' => 1, 'P' => 1.6, 'B' => 3.1, 'F' => 5.2];
        $seats = ['E' => 150, 'P' => 24, 'B' => 12, 'F' => 4];

        $scheduler = app(ScheduleService::class);

        foreach ($routes as [$code, $number, $from, $to, $time, $minutes, $stops, $fare, $classCodes, $days]) {
            $airline = $airlines[$code];
            $flight = Flight::updateOrCreate(['flight_number' => $number], [
                'airline_id' => $airline->airline_id,
                'origin_airport_id' => $airports[$from],
                'destination_airport_id' => $airports[$to],
                'departure_time' => $time,
                'duration_minutes' => $minutes,
                'stops' => $stops,
                'baggage_allowance' => '7 kg cabin + 20 kg checked',
                'is_active' => true,
            ]);

            foreach (str_split($classCodes) as $c) {
                $flight->fares()->updateOrCreate(['travel_class' => $classes[$c]->value], [
                    'price' => round($fare * $multipliers[$c], -1),
                    'seats' => $c === 'E' ? min($seats['E'], $airline->seats) : $seats[$c],
                ]);
            }

            $scheduler->createRange($flight, today()->toDateString(), today()->addDays(60)->toDateString(), $days);
        }

        foreach (CarbonPeriod::create(today()->addDay(), today()->addDays(21)) as $day) {
            if ($day->isSunday()) {
                continue;
            }
            foreach (['09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00'] as $start) {
                AppointmentSlot::firstOrCreate(
                    ['date' => $day->toDateString(), 'start_time' => $start . ':00'],
                    ['end_time' => date('H:i:s', strtotime($start) + 3600), 'capacity' => 1, 'is_active' => true],
                );
            }
        }

        $this->command?->info('Demo flights, schedules and appointment slots created.');
    }
}
