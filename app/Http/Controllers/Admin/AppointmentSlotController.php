<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppointmentSlot;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AppointmentSlotController extends Controller
{
    public function index(Request $request)
    {
        $from = rescue(fn () => Carbon::parse($request->query('from', today()->toDateString())), today(), false);

        $slots = AppointmentSlot::withCount('activeAppointments')
            ->whereDate('date', '>=', $from)
            ->orderBy('date')->orderBy('start_time')
            ->paginate(60)
            ->withQueryString();

        return view('admin.appointments.slots', [
            'slots' => $slots,
            'days' => $slots->getCollection()->groupBy(fn ($s) => $s->date->toDateString()),
            'from' => $from,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date', 'before_or_equal:' . now()->addMonths(6)->toDateString()],
            'weekdays' => ['required', 'array', 'min:1'],
            'weekdays.*' => ['integer', 'between:1,7'],
            'day_start' => ['required', 'date_format:H:i'],
            'day_end' => ['required', 'date_format:H:i', 'after:day_start'],
            'length' => ['required', 'integer', 'in:15,30,45,60,90,120'],
            'capacity' => ['required', 'integer', 'min:1', 'max:20'],
        ], [
            'weekdays.required' => 'Choose at least one weekday.',
            'end_date.before_or_equal' => 'Slots can be created up to six months ahead.',
        ], ['day_start' => 'opening time', 'day_end' => 'closing time', 'length' => 'slot length']);

        $created = 0;
        $skipped = 0;
        $weekdays = array_map('intval', $data['weekdays']);

        foreach (CarbonPeriod::create($data['start_date'], $data['end_date']) as $day) {
            if (! in_array($day->dayOfWeekIso, $weekdays, true)) {
                continue;
            }
            $start = Carbon::parse($day->toDateString() . ' ' . $data['day_start']);
            $close = Carbon::parse($day->toDateString() . ' ' . $data['day_end']);

            while ($start->copy()->addMinutes($data['length'])->lessThanOrEqualTo($close)) {
                $end = $start->copy()->addMinutes($data['length']);
                $exists = AppointmentSlot::whereDate('date', $day)->where('start_time', $start->format('H:i:s'))->exists();

                if ($exists || $start->isPast()) {
                    $skipped++;
                } else {
                    AppointmentSlot::create([
                        'date' => $day->toDateString(),
                        'start_time' => $start->format('H:i:s'),
                        'end_time' => $end->format('H:i:s'),
                        'capacity' => $data['capacity'],
                        'is_active' => true,
                    ]);
                    $created++;
                }
                $start = $end;
            }
        }

        $message = "{$created} slot(s) created." . ($skipped ? " {$skipped} skipped because they already exist or have passed." : '');

        return redirect()->route('admin.slots.index', ['from' => $data['start_date']])->with($created ? 'success' : 'error', $message);
    }

    public function toggle(AppointmentSlot $slot)
    {
        $slot->update(['is_active' => ! $slot->is_active]);

        return back()->with('success', 'Slot ' . ($slot->is_active ? 'opened' : 'closed — customers can no longer pick it') . '.');
    }

    public function destroy(AppointmentSlot $slot)
    {
        if ($slot->appointments()->exists()) {
            return back()->with('error', 'This slot has appointments. Close it instead.');
        }

        $slot->delete();

        return back()->with('success', 'Slot deleted.');
    }
}
