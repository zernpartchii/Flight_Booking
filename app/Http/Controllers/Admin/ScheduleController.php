<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ScheduleStatus;
use App\Http\Controllers\Controller;
use App\Models\Flight;
use App\Models\FlightSchedule;
use App\Services\ScheduleService;
use App\Services\SeatInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ScheduleController extends Controller
{
    public function __construct(private readonly ScheduleService $service)
    {
    }

    public function index(Request $request, SeatInventory $inventory)
    {
        $when = $request->query('when', 'upcoming');

        $schedules = FlightSchedule::with('flight.airline', 'flight.origin', 'flight.destination', 'flight.fares')
            ->when($request->query('flight'), fn ($q, $id) => $q->where('flight_id', $id))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('date'), fn ($q, $d) => $q->whereDate('departs_at', $d))
            ->when(! $request->query('date') && $when === 'upcoming', fn ($q) => $q->where('departs_at', '>=', now()->startOfDay())->orderBy('departs_at'))
            ->when(! $request->query('date') && $when === 'past', fn ($q) => $q->where('departs_at', '<', now()->startOfDay())->orderByDesc('departs_at'))
            ->orderBy('departs_at')
            ->paginate(20)
            ->withQueryString();

        $schedules->getCollection()->each(fn ($s) => $s->occupancy = $inventory->occupancy($s));

        return view('admin.schedules.index', [
            'schedules' => $schedules,
            'flights' => Flight::with('origin', 'destination')->orderBy('flight_number')->get(),
            'when' => $when,
        ]);
    }

    public function calendar(Request $request)
    {
        $month = rescue(fn () => Carbon::createFromFormat('Y-m', (string) $request->query('month'))->startOfMonth(), now()->startOfMonth(), false);

        $perDay = FlightSchedule::whereBetween('departs_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->get(['departs_at', 'status'])
            ->groupBy(fn ($s) => $s->departs_at->toDateString())
            ->map(fn ($day) => [
                'total' => $day->count(),
                'cancelled' => $day->where('status', ScheduleStatus::Cancelled)->count(),
            ]);

        return view('admin.schedules.calendar', compact('month', 'perDay'));
    }

    public function create(Request $request)
    {
        return view('admin.schedules.create', [
            'flights' => Flight::with('origin', 'destination', 'airline')->where('is_active', true)->orderBy('flight_number')->get(),
            'selected' => $request->query('flight'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'flight_id' => ['required', 'exists:flights,id'],
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date', 'before_or_equal:' . now()->addYear()->toDateString()],
            'weekdays' => ['nullable', 'array'],
            'weekdays.*' => ['integer', 'between:1,7'],
            'departure_time' => ['nullable', 'date_format:H:i'],
        ], ['end_date.before_or_equal' => 'Schedules can be created up to one year ahead.'], [
            'flight_id' => 'flight', 'start_date' => 'start date', 'end_date' => 'end date',
        ]);

        $flight = Flight::findOrFail($data['flight_id']);
        $result = $this->service->createRange(
            $flight, $data['start_date'], $data['end_date'],
            array_map('intval', $data['weekdays'] ?? []), $data['departure_time'] ?? null,
        );

        $message = "{$result['created']} departure(s) of {$flight->flight_number} scheduled.";
        if ($result['skipped']) {
            $message .= ' ' . count($result['skipped']) . ' date(s) skipped because the flight already operates that day or the time has passed.';
        }

        return redirect()->route('admin.schedules.index', ['flight' => $flight->id])
            ->with($result['created'] ? 'success' : 'error', $message);
    }

    public function edit(FlightSchedule $schedule)
    {
        $schedule->load('flight.airline', 'flight.origin', 'flight.destination');
        $bookings = $schedule->bookingsQuery()->count();

        return view('admin.schedules.edit', compact('schedule', 'bookings'));
    }

    public function update(Request $request, FlightSchedule $schedule)
    {
        $data = $request->validate([
            'departs_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'status' => ['required', Rule::in([ScheduleStatus::Scheduled->value, ScheduleStatus::Delayed->value, ScheduleStatus::Completed->value])],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [], ['departs_at' => 'departure date and time']);

        if ($schedule->status === ScheduleStatus::Cancelled) {
            return back()->with('error', 'Cancelled departures cannot be changed.');
        }

        $departs = Carbon::createFromFormat('Y-m-d\TH:i', $data['departs_at']);
        if ($this->service->hasConflict($schedule->flight, $departs, $schedule->id)) {
            return back()->withInput()->withErrors(['departs_at' => "{$schedule->flight->flight_number} already operates on that day."]);
        }
        if ($data['status'] === ScheduleStatus::Completed->value && $departs->isFuture()) {
            return back()->withInput()->withErrors(['status' => 'A departure in the future cannot be marked completed.']);
        }

        $schedule->update([
            'departs_at' => $departs,
            'arrives_at' => $departs->copy()->addMinutes($schedule->flight->duration_minutes),
            'status' => $data['status'],
            'notes' => $data['notes'] ?? null,
        ]);

        return redirect()->route('admin.schedules.index', ['flight' => $schedule->flight_id])->with('success', 'Departure updated.');
    }

    public function cancel(Request $request, FlightSchedule $schedule)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']]);

        if ($schedule->status === ScheduleStatus::Cancelled) {
            return back()->with('error', 'This departure is already cancelled.');
        }

        $affected = $this->service->cancel($schedule, $request->user(), $data['reason']);

        return back()->with('success', "Departure cancelled. {$affected} booking(s) on it were cancelled.");
    }

    public function destroy(FlightSchedule $schedule)
    {
        if ($schedule->bookingsQuery()->exists()) {
            return back()->with('error', 'This departure has bookings. Cancel it instead so customers are kept informed.');
        }

        $schedule->delete();

        return back()->with('success', 'Departure deleted.');
    }
}
