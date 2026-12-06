<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\BookingStatus;
use App\Enums\PaymentRecordStatus;
use App\Enums\ScheduleStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Booking;
use App\Models\Flight;
use App\Models\FlightSchedule;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $bookingCounts = Booking::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $metrics = [
            'flights' => Flight::count(),
            'active_flights' => Flight::where('is_active', true)->count(),
            'upcoming' => FlightSchedule::whereIn('status', ScheduleStatus::bookable())
                ->whereBetween('departs_at', [now(), now()->addDays(7)])->count(),
            'bookings' => (int) $bookingCounts->sum(),
            'pending' => (int) ($bookingCounts[BookingStatus::Pending->value] ?? 0),
            'confirmed' => (int) ($bookingCounts[BookingStatus::Confirmed->value] ?? 0),
            'customers' => User::customers()->count(),
            'appointments' => Appointment::whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Approved->value])
                ->whereHas('slot', fn ($q) => $q->whereDate('date', '>=', today()))->count(),
            'revenue_month' => (float) Payment::where('status', PaymentRecordStatus::Verified)
                ->whereBetween('reviewed_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount'),
            'payments_to_verify' => Payment::where('status', PaymentRecordStatus::Submitted)->count(),
        ];

        // Bookings created per day, last 30 days (grouped in PHP to stay database-agnostic).
        $since = today()->subDays(29);
        $perDay = Booking::where('created_at', '>=', $since)->pluck('created_at')
            ->countBy(fn ($d) => $d->toDateString());
        $trend = collect(range(0, 29))->mapWithKeys(function ($i) use ($since, $perDay) {
            $d = $since->copy()->addDays($i)->toDateString();

            return [Carbon::parse($d)->format('M j') => (int) ($perDay[$d] ?? 0)];
        });

        $statusDistribution = collect(BookingStatus::cases())
            ->mapWithKeys(fn ($s) => [$s->label() => (int) ($bookingCounts[$s->value] ?? 0)]);

        $popular = Booking::query()
            ->join('flight_schedules as s', 's.id', '=', 'bookings.outbound_schedule_id')
            ->join('flights as f', 'f.id', '=', 's.flight_id')
            ->join('airports as a', 'a.id', '=', 'f.destination_airport_id')
            ->whereIn('bookings.status', BookingStatus::holdingSeats())
            ->selectRaw('a.city, a.code, COUNT(*) as total')
            ->groupBy('a.city', 'a.code')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $recent = Booking::with('user', 'outbound.flight.origin', 'outbound.flight.destination')
            ->latest()->take(6)->get();

        $departures = FlightSchedule::with('flight.airline', 'flight.origin', 'flight.destination', 'flight.fares')
            ->whereIn('status', ScheduleStatus::bookable())
            ->whereBetween('departs_at', [now(), now()->addDay()->endOfDay()])
            ->orderBy('departs_at')->take(6)->get();

        $pendingAppointments = Appointment::with('slot')->where('status', AppointmentStatus::Pending)
            ->latest()->take(5)->get();

        return view('admin.dashboard', compact(
            'metrics', 'trend', 'statusDistribution', 'popular', 'recent', 'departures', 'pendingAppointments'
        ));
    }
}
